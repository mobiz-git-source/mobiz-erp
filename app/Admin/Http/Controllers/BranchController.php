<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use App\Admin\Models\Branch;
use App\Admin\Models\Store;
use DB;

class BranchController extends Controller
{
    public function branch($id)
    {
        try {
            $store = Store::findOrFail($id);
            $branches = Branch::where('store_id', $id)->orderBy('branch_id')->get();
            
            return view('admin::store.branch', compact('store', 'branches'));
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    public function branch_store(Request $request)
    {
        $request->validate([
            'branch_name' => 'required|array',
            'branch_name.*' => 'required|string|max:255',
            'phone.*' => 'nullable|string|max:20',
            'email.*' => 'nullable|email|max:100',
            'address.*' => 'nullable|string',
            'is_default.*' => 'nullable|boolean'
        ]);

        try {
            DB::transaction(function () use ($request) {
                $branchesData = [];
                
                foreach ($request->branch_name as $key => $branchName) {
                    if (!empty($branchName)) {
                        // Get current max branch_id for this store
                        $maxBranchId = Branch::where('store_id', $request->store_id)->max('branch_id');
                        $newBranchId = ($maxBranchId ?? 0) + 1;
                        
                        $branchesData[] = [
                            'branch_id' => $newBranchId,
                            'branch_name' => $branchName,
                            'address' => $request->address[$key] ?? null,
                            'phone' => $request->phone[$key] ?? null,
                            'email' => $request->email[$key] ?? null,
                             'prefix' => $request->prefix[$key] ?? null,
                            'store_id' => $request->store_id,
                            
                            'is_default' => isset($request->is_default[$key]) ? 1 : 0,
                            'created_at' => now(),
                            'updated_at' => now()
                        ];
                    }
                }
                
                // Handle default branches - only one can be default
                $hasDefault = false;
                foreach ($branchesData as &$branchData) {
                    if ($branchData['is_default']) {
                        if (!$hasDefault) {
                            $hasDefault = true;
                        } else {
                            $branchData['is_default'] = 0;
                        }
                    }
                }
                
                // If any branch is set as default, remove default from existing branches
                if ($hasDefault) {
                    Branch::where('store_id', $request->store_id)->update(['is_default' => 0]);
                }
                
                Branch::insert($branchesData);
            });

            return redirect()->route('admin.store.branch', $request->store_id)
                ->with('success', count($request->branch_name) . ' branch(es) created successfully');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function branch_update(Request $request, $id)
    {
        try {
            $branch = Branch::findOrFail($id);
            
            $request->validate([
                'branch_name' => 'required|string|max:255',
                'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:100',
                'address' => 'nullable|string',
                'is_default' => 'nullable|boolean'
            ]);

            DB::transaction(function () use ($request, $branch) {
                if ($request->has('is_default') && $request->is_default == 1) {
                    Branch::where('store_id', $branch->store_id)
                        ->where('id', '!=', $branch->id)
                        ->update(['is_default' => 0]);
                }
                
                $branch->update([
                    'branch_name' => $request->branch_name,
                    'address' => $request->address,
                    'phone' => $request->phone,
                    'email' => $request->email,
                    'is_default' => $request->has('is_default') ? 1 : 0,
                     'prefix' => $request->prefix,
                ]);
            });

            return redirect()->route('admin.store.branch', $branch->store_id)
                ->with('success', 'Branch updated successfully');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function branch_delete($id)
    {
        try {
            $branch = Branch::findOrFail($id);
            $storeId = $branch->store_id;
            
            // Prevent deleting only default branch
            if ($branch->is_default == 1) {
                $count = Branch::where('store_id', $branch->store_id)->count();
                if ($count == 1) {
                    return redirect()->route('admin.store.branch', $storeId)
                        ->with('error', 'Default branch cannot be deleted. At least one branch is required.');
                }
            }
            
            DB::transaction(function () use ($branch, $storeId) {
                $branch->delete();
                
                // If deleted branch was default, set another branch as default
                $remainingBranches = Branch::where('store_id', $storeId)->get();
                if ($branch->is_default == 1 && $remainingBranches->count() > 0) {
                    $remainingBranches->first()->update(['is_default' => 1]);
                }
            });

            return redirect()->route('admin.store.branch', $storeId)
                ->with('success', 'Branch deleted successfully');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
    
    // AJAX method for single branch add
    public function branch_store_single(Request $request)
    {
        $request->validate([
            'branch_name' => 'required|string|max:255',
            'store_id' => 'required|exists:stores,id'
        ]);

        try {
            DB::transaction(function () use ($request) {
                if ($request->is_default == 1) {
                    Branch::where('store_id', $request->store_id)->update(['is_default' => 0]);
                }
                
                $count = Branch::where('store_id', $request->store_id)->count();
                
                $branch = Branch::create([
                    'branch_id' => $count + 1,
                    'branch_name' => $request->branch_name,
                    'address' => $request->address,
                    'phone' => $request->phone,
                    'email' => $request->email,
                    'store_id' => $request->store_id,
                    'is_default' => $request->is_default ?? 0,
                    'prefix' => $request->prefix,
                ]);
                
                return $branch;
            });

            return response()->json(['success' => true, 'message' => 'Branch added successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }


public function setDefault(Request $request, $id)
{
    try {
        $branch = Branch::findOrFail($id);
        
        DB::transaction(function () use ($branch) {
            // Remove default from all branches of this store
            Branch::where('store_id', $branch->store_id)
                ->update(['is_default' => 0]);
            
            // Set new default branch
            $branch->is_default = 1;
            $branch->save();
        });
        
        return response()->json([
            'success' => true,
            'message' => 'Default branch updated successfully'
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}
}