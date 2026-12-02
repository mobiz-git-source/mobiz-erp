<?php
// app/Services/BankReconciliationMatchEngine.php

namespace App\Services;

use App\Models\BankStatementLine;
use App\Models\AccountTransactions;
use App\Models\BankReconciliationMatch;
use App\Models\BankReconciliationSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class BankReconciliationMatchEngine
{
    /**
     * Run smart matching for all unmatched lines in a session
     */
    public function runForSession($sessionId)
    {
        $session = BankReconciliationSession::with('statementLines')->findOrFail($sessionId);
        
        if ($session->status == 'locked') {
            throw new \Exception('Session is locked');
        }

        $results = [
            'strong_matches' => 0,
            'partial_matches' => 0,
            'needs_review' => 0
        ];

        foreach ($session->statementLines as $line) {
            if ($line->match_status == 'unmatched' || $line->match_status == 'partial') {
                $matchResult = $this->findMatchesForLine($line);
                
                if ($matchResult['strong_match']) {
                    $results['strong_matches']++;
                } elseif ($matchResult['partial_match']) {
                    $results['partial_matches']++;
                } elseif ($matchResult['needs_review']) {
                    $results['needs_review']++;
                }
            }
        }

        return $results;
    }

    /**
     * Find matches for a specific statement line
     */
    public function findMatchesForLine(BankStatementLine $line)
    {
        $amount = $line->withdrawal > 0 ? $line->withdrawal : $line->deposit;
        $remaining = $amount - ($line->matched_amount ?? 0);
        
        $result = [
            'strong_match' => false,
            'partial_match' => false,
            'needs_review' => false,
            'matches' => []
        ];

        // If already fully matched, skip
        if ($remaining <= 0) {
            return $result;
        }

        // Rule 1: Transaction ID / Reference Match (Highest confidence for CRO entries)
        if (!empty($line->transaction_id)) {
            $refMatches = $this->findByReferenceNumber($line, $remaining);
            if (!empty($refMatches)) {
                $result['strong_match'] = true;
                $result['matches'] = $refMatches;
                $this->createMatchSuggestions($line, $refMatches);
                return $result;
            }
        }

        // Rule 2: Cheque Number + Amount
        if (!empty($line->cheque_number)) {
            $chequeMatches = $this->findChequeMatches($line, $remaining);
            if (!empty($chequeMatches)) {
                $result['strong_match'] = true;
                $result['matches'] = $chequeMatches;
                $this->createMatchSuggestions($line, $chequeMatches);
                return $result;
            }
        }

        // Rule 3: Same amount + near date (±3 days)
        $exactMatches = $this->findExactAmountMatches($line, $remaining);
        if (!empty($exactMatches)) {
            $result['strong_match'] = true;
            $result['matches'] = $exactMatches;
            $this->createMatchSuggestions($line, $exactMatches);
            return $result;
        }

        // Rule 4: Partial matches (multiple GL entries)
        $partialMatches = $this->findPartialMatches($line, $remaining);
        if (!empty($partialMatches)) {
            $result['partial_match'] = true;
            $result['matches'] = $partialMatches;
            $result['needs_review'] = true;
            $this->createPartialMatchSuggestions($line, $partialMatches);
            return $result;
        }

        return $result;
    }

    /**
     * Find matches by reference number (Transaction ID)
     */
    private function findByReferenceNumber(BankStatementLine $line, $remaining)
    {
        $amount = $line->withdrawal > 0 ? $line->withdrawal : $line->deposit;
        
        // Clean the transaction ID (remove any extra characters)
        $refNo = trim($line->transaction_id);
        
        Log::info("Looking for reference: {$refNo} with amount: {$amount}");
        
        // Find transactions with matching reference number
        $candidates = AccountTransactions::store()
            ->where('account_id', $line->session->bank_account_id)
            ->whereIn('reconcile_status', ['unreconciled', 'partial'])
            ->where('reference_no', 'LIKE', '%' . $refNo . '%')
            ->whereBetween('date', [
                Carbon::parse($line->txn_date)->subDays(5),
                Carbon::parse($line->txn_date)->addDays(5)
            ])
            ->get();

        $matches = [];

        foreach ($candidates as $gl) {
            $glAmount = $gl->dr > 0 ? $gl->dr : $gl->cr;
            $remainingGl = $glAmount - ($gl->reconciled_amount ?? 0);
            
            // Check if amounts match
            if (abs($glAmount - $amount) < 0.01 && $remainingGl > 0) {
                $matches[] = [
                    'gl_id' => $gl->id,
                    'amount' => min($amount, $remainingGl),
                    'confidence' => 100,
                    'match_type' => 'reference',
                    'gl_entry' => $gl,
                    'statement_line' => $line
                ];
            }
        }

        return $matches;
    }

    /**
     * Find matches by cheque number
     */
    private function findChequeMatches(BankStatementLine $line, $remaining)
    {
        $amount = $line->withdrawal > 0 ? $line->withdrawal : $line->deposit;
        
        // Clean cheque number
        $chequeNo = trim($line->cheque_number, ' "');
        
        return AccountTransactions::store()
            ->where('account_id', $line->session->bank_account_id)
            ->whereIn('reconcile_status', ['unreconciled', 'partial'])
            ->where(function($query) use ($chequeNo) {
                $query->where('cheque_no', $chequeNo)
                      ->orWhere('cheque_no', 'LIKE', '%' . $chequeNo . '%');
            })
            ->where(function($query) use ($amount) {
                $query->where('dr', $amount)
                      ->orWhere('cr', $amount);
            })
            ->whereBetween('date', [
                Carbon::parse($line->txn_date)->subDays(30),
                Carbon::parse($line->txn_date)->addDays(30)
            ])
            ->get()
            ->map(function($gl) use ($amount, $line) {
                $glAmount = $gl->dr > 0 ? $gl->dr : $gl->cr;
                $remainingGl = $glAmount - ($gl->reconciled_amount ?? 0);
                
                return [
                    'gl_id' => $gl->id,
                    'amount' => min($glAmount, $remainingGl),
                    'confidence' => 100,
                    'match_type' => 'cheque',
                    'gl_entry' => $gl,
                    'statement_line' => $line
                ];
            })
            ->toArray();
    }

    /**
     * Find exact amount matches with date proximity (±3 days)
     */
    private function findExactAmountMatches(BankStatementLine $line, $remaining)
    {
        $amount = $line->withdrawal > 0 ? $line->withdrawal : $line->deposit;
        
        // Get potential matches within ±3 days
        $candidates = AccountTransactions::store()
            ->where('account_id', $line->session->bank_account_id)
            ->whereIn('reconcile_status', ['unreconciled', 'partial'])
            ->whereBetween('date', [
                Carbon::parse($line->txn_date)->subDays(3),
                Carbon::parse($line->txn_date)->addDays(3)
            ])
            ->get();

        $matches = [];

        foreach ($candidates as $gl) {
            $glAmount = $gl->dr > 0 ? $gl->dr : $gl->cr;
            $remainingGl = $glAmount - ($gl->reconciled_amount ?? 0);
            
            // Check if amounts match (within 0.01 tolerance)
            if (abs($glAmount - $amount) < 0.01 && $remainingGl > 0) {
                // Calculate confidence based on date difference
                $dateDiff = abs(Carbon::parse($gl->date)->c2DiffInDays(Carbon::parse($line->txn_date)));
                $confidence = $dateDiff == 0 ? 100 : ($dateDiff <= 1 ? 95 : ($dateDiff <= 3 ? 90 : 85));
                
                $matches[] = [
                    'gl_id' => $gl->id,
                    'amount' => min($amount, $remainingGl),
                    'confidence' => $confidence,
                    'match_type' => 'exact',
                    'date_diff' => $dateDiff,
                    'gl_entry' => $gl,
                    'statement_line' => $line
                ];
            }
        }

        // Sort by confidence (highest first)
        usort($matches, function($a, $b) {
            return $b['confidence'] - $a['confidence'];
        });

        return $matches;
    }

    /**
     * Find partial matches (multiple GL entries for one bank line)
     */
    private function findPartialMatches(BankStatementLine $line, $remaining)
    {
        $amount = $line->withdrawal > 0 ? $line->withdrawal : $line->deposit;
        
        // Get all unreconciled entries within a wider date range
        $candidates = AccountTransactions::store()
            ->where('account_id', $line->session->bank_account_id)
            ->whereIn('reconcile_status', ['unreconciled', 'partial'])
            ->whereBetween('date', [
                Carbon::parse($line->txn_date)->subDays(10),
                Carbon::parse($line->txn_date)->addDays(10)
            ])
            ->orderBy('date')
            ->get();

        $matches = [];
        $totalMatched = 0;

        foreach ($candidates as $gl) {
            if ($totalMatched >= $remaining - 0.01) break;

            $glAmount = $gl->dr > 0 ? $gl->dr : $gl->cr;
            $remainingGl = $glAmount - ($gl->reconciled_amount ?? 0);
            
            if ($remainingGl > 0) {
                $matchAmount = min($remainingGl, $remaining - $totalMatched);
                
                $matches[] = [
                    'gl_id' => $gl->id,
                    'amount' => $matchAmount,
                    'confidence' => 70,
                    'match_type' => 'partial',
                    'gl_entry' => $gl,
                    'statement_line' => $line
                ];
                
                $totalMatched += $matchAmount;
            }
        }

        // If we can match the full amount with multiple entries
        if (abs($totalMatched - $amount) < 0.01) {
            return $matches;
        }

        return [];
    }

    /**
     * Create match suggestions in database
     */
    private function createMatchSuggestions(BankStatementLine $line, array $matches)
    {
        DB::transaction(function() use ($line, $matches) {
            foreach ($matches as $match) {
                // Check if match already exists
                $existing = BankReconciliationMatch::where('statement_line_id', $line->id)
                    ->where('account_transaction_id', $match['gl_id'])
                    ->first();

                if (!$existing) {
                    BankReconciliationMatch::create([
                        'statement_line_id' => $line->id,
                        'account_transaction_id' => $match['gl_id'],
                        'matched_amount' => $match['amount'],
                        'store_id' => $line->store_id,
                        'user_id' => $line->user_id
                    ]);

                    // Update statement line status to indicate it has suggestions
                    if ($line->match_status == 'unmatched') {
                        $line->match_status = 'suggested';
                        $line->save();
                    }
                }
            }
        });
    }

    /**
     * Create partial match suggestions (needs review)
     */
    private function createPartialMatchSuggestions(BankStatementLine $line, array $matches)
    {
        // For partial matches, update status to needs review
        if ($line->match_status == 'unmatched' || $line->match_status == 'suggested') {
            $line->match_status = 'needs_review';
            $line->save();
        }
    }

    /**
     * Run matching for all lines (called after upload)
     */
    public function runAutoMatching($sessionId)
    {
        $session = BankReconciliationSession::with('statementLines')->findOrFail($sessionId);
        
        $stats = [
            'total' => 0,
            'strong_matches' => 0,
            'needs_review' => 0,
            'unmatched' => 0
        ];

        foreach ($session->statementLines as $line) {
            $stats['total']++;
            
            $result = $this->findMatchesForLine($line);
            
            if ($result['strong_match']) {
                $stats['strong_matches']++;
                Log::info("Strong match found for line {$line->id}");
            } elseif ($result['needs_review']) {
                $stats['needs_review']++;
                Log::info("Needs review for line {$line->id}");
            } else {
                $stats['unmatched']++;
                Log::info("No match for line {$line->id}");
            }
        }

        return $stats;
    }
}