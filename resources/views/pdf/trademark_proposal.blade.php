<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trademark Proposal - {{ $quotation->quotation_no }}</title>
    <style>
        
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            color: #333;
            
        }

        .page-bg {
    position: fixed;
    top: 55px; 
    left: 0;
    width: 210mm;
    height: 100%;
    z-index: -1;
}

.page-bg img {
    width: 95%;
    height: 100%;
    object-fit: cover;
    object-position: center 500px; /* move down */
}

.page{
    width: 210mm;
    padding: 20px 40px 20px 20px;
    margin: 0 auto;
    position: relative;
    page-break-after: always;
    box-sizing: border-box;
    clear: both;
    
    
}

        .content-area{
    width: 85%;
    max-width: 750px;
}
        .page.landscape {
            width: 297mm;
            min-height: 210mm;
        }
        

        .company-name {
            font-size: 28px;
            font-weight: bold;
            color: #2980b9;
        }
        .title {
    font-size: 20px;
    font-weight: bold;
    color: #0c4061;  /* Blue color */
 
   
   
}
        
/* Contact Info Styles */
.contact-info {
    margin: 20px 0;
    width: 100%;
    max-width: 800px;
}

.contact-row {
    display: flex;
    margin-bottom: 8px;
    align-items: flex-start;
    width: 100%;
}

.contact-label {
    width: 200px; /* Fixed width for all labels */
    font-weight: bold;
    color: #333;
    flex-shrink: 0;
    padding-right: 10px;
    white-space: nowrap; /* Prevents label from wrapping */
}

.contact-value {
    flex: 1;
    color: #555;
    word-wrap: break-word;
    line-height: 1;
}

/* Special handling for address to maintain alignment with multi-line content */
.address-value {
    flex: 1;
    color: #555;
    word-wrap: break-word;
    line-height: 1;
}

.address-value p {
    margin: 0;
}

/* For empty values */
.contact-value:empty:before {
    content: "—";
    color: #999;
}

   
        /* Section Styles */
        .section-title {
            font-size: 18px;
            font-weight: bold;
            color: #044067;
           margin: 10px 0 5px 0;
            padding-bottom: 5px;
           
        }
        .section-title.white {
           
            color: #044067;
           
        }
        
        /* Stage Boxes */
        .stage-container {
            margin: 5px 0;
        }
        .stage-item {
            display: flex;
            margin-bottom: 8px;
        }
        .stage-number {
            width: 100px;
          
            font-weight: bold;
            padding: 10px;
            text-align: center;
           
        }
        .stage-content {
            flex: 1;
            padding: 1px 35px;
            
           
        }
        .stage-content ul {
            margin: 5px 0;
            padding-left: 20px;
        }
        
        /* Table Styles */
        .table {
            width: 85%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 14px;
        }
        .table th {
            background-color: #e0e0e0;
            font-weight: bold;
            padding: 10px;
            border: 1px solid #999;
            text-align: center;
        }
        .table td {
            padding: 8px 10px;
            border: 1px solid #999;
        }
        .table td.right {
            text-align: right;
        }
        .table td.center {
            text-align: center;
        }
        
        /* Fees Table */
        .fees-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        .fees-table th {
            /* background-color: #e0e0e0; */
            padding: 10px;
            border: 1px solid #999;
            font-weight: bold;
            text-align: center;
        }
        .fees-table td {
            padding: 8px 10px;
            border: 1px solid #999;
        }


         .country-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        .country-table th {
            /* background-color: #e0e0e0; */
            padding: 10px;
            border: 1px solid #999;
            font-weight: bold;
            text-align: center;
        }
        .country-table td {
            padding: 8px 10px;
            border: 1px solid #999;
        }
        
        /* Documents List */




.doc-table {
    width: 100%;
    border-collapse: collapse;
}

.doc-table td {
    vertical-align: top;   /* 🔥 key for alignment */
    padding-bottom: 10px;
}

.doc-table .icon {
    width: 25px;           /* fixed icon column */
}

.doc-table .text {
    text-align: justify;
    line-height: 1.5;
}
        
        /* Notes */
        .note-box {
            margin: 15px 0;
            padding: 10px;
            background-color: #f9f9f9;
            border-left: 4px solid #2980b9;
        }
        .note-title {
            font-weight: bold;
            display: inline-block;
            width: 60px;
        }
        
        /* Payment Terms */
        .terms-list {
            list-style: none;
            padding: 0;
        }
        .terms-list li {
            margin-bottom: 8px;
            padding-left: 20px;
            position: relative;
        }
        .terms-list li:before {
            content: "•";
            position: absolute;
            left: 0;
            color: #01080d;
            
            
        }
        
        /* About Us Section */
        .about-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin: 20px 0;
        }
        .about-item {
            flex: 1 1 45%;
            margin-bottom: 20px;
        }
        .about-title {
            font-size: 16px;
            font-weight: bold;
            color: #2980b9;
            margin-bottom: 10px;
        }
        
        /* Contact Table */
        .contact-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        .contact-table th {
            background-color: #e0e0e0;
            padding: 8px;
            border: 1px solid #999;
            font-weight: bold;
            text-align: center;
        }
        .contact-table td {
            padding: 8px;
            border: 1px solid #999;
        }
        
        /* Ref Number */
        .ref-number {
            font-size: 16px;
            font-weight: bold;
            margin: 20px 0;
            padding: 1px;
           
        }
        
        /* Disclaimer */
      .disclaimer {
    font-size: 13px;
    font-style: italic;
    margin: 20px 0;
    padding: 8px;
    width: 75%;
    text-align: justify;
}
        
        /* Footer */
        .footer {
            position: absolute;
            bottom: 20px;
            left: 25px;
            right: 25px;
            font-size: 10px;
            color: #999;
            text-align: center;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }

        @page {
    margin-top: 120px;
}

.pdf-header{
    position: fixed;
    top: -90px;
    left: 0;
    right: 0;
    height: 80px;
    
}

.logo-left{
    float: left;
}

.logo-right{
    float: right;
}

/* Increase padding for all table cells */
.country-table td, 
.country-table th {
    padding: 20px 15px;  /* Increased top/bottom padding */
}

/* OR use height property */
.country-table tr {
    height: 80px;  /* Fixed height for all rows */
}
        
        /* Utility Classes */
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-bold { font-weight: bold; }
        .mt-20 { margin-top: 20px; }
        .mb-10 { margin-bottom: 10px; }
        .page-break { page-break-after: always; }

        
    </style>
    
</head>
<body>
    @php
    // Calculate total pages - adjust based on your actual page count
    $totalPages = 9; // You have 7 pages in your document
    $currentPage = 0;
@endphp
<div class="page-bg">
    <img src="{{ public_path('images/Aieque_background.png') }}">
</div>
{{-- PAGE 1: Cover Page --}}
<div class="pdf-header">
    <div class="logo-left">

        <img src="{{ public_path('images/logo1.png') }}" width="200">
    </div>

    <div class="logo-right">
        
        <img src="{{ public_path('images/logo-aieque.jpg') }}" width="120">
    </div>
</div>
 
{{-- PAGE 1: Cover Page --}}
<div class="page" style="padding-left:0;">
   
     <div class="content-area">

    
   <div class="title" style="margin:30px 0 30px 220px;">
    {{ $templateTitle ?? 'GCC & UAE PROPOSAL' }}
    @if(($quotation->fast_track ?? 'No') === 'Yes')
        - FAST TRACK
    @endif
</div>
    <!-- Rest of your content -->

       <!-- <div style="margin:150px 0 0 210px;">
            <div style="display: inline-block; background: white; margin-top:-100px; border-radius: 12px; box-shadow: 0 4px 12px rgba(41, 128, 185, 0.15);">
                <img src="{{ public_path('images/logo-aieque.jpg') }}" 
                     width="200" 
                     height="auto" 
                     alt="Center Image"
                     >
            </div>
        </div> -->
   
    <br><br><br>
    
       
    <div class="contact-info">
    <div class="contact-row">
        <span class="contact-label">Contact Person: Mr. | M/s.:</span>
        <span class="contact-value">{{ $quotation->contactPerson->name ?? 'N/A' }}</span>
    </div>
    
    <div class="contact-row">
        <span class="contact-label">Company Name:</span>
        <span class="contact-value">{{ $quotation->customer->name ?? 'N/A' }}</span>
    </div>
    
    <div class="contact-row">
        <span class="contact-label">Address & P.O. Box Number:</span>
        <span class="contact-value address-value">
            @if(!empty($quotation->customer->address))
                {!! nl2br(e($quotation->customer->address)) !!}
            @else
                N/A
            @endif
        </span>
    </div>
    
    <div class="contact-row">
        <span class="contact-label">Email ID:</span>
        <span class="contact-value">{{ $quotation->customer->email ?? $userEmail }}</span>
    </div>
    
    <div class="contact-row">
        <span class="contact-label">Tel:</span>
        <span class="contact-value">{{ $quotation->customer->telephone ?? 'N/A' }}</span>
    </div>
    
    <div class="contact-row">
        <span class="contact-label">Mob:</span>
        <span class="contact-value">{{ $quotation->customer->contact_number ?? $userMobile }}</span>
    </div>
    
    <div class="contact-row">
        <span class="contact-label">Date of Preparation:</span>
        <span class="contact-value">{{ $quotation->created_at->format('d M Y') }}</span>
    </div>
</div>
    <br><br><br><br><br> <br><br>
    <div class="ref-number">
        REF: {{ $quotation->quotation_no }}
    </div>
    
</div>

@php $currentPage++; @endphp
<div style="position: absolute; bottom: -5px; right: 90px; font-size: 11px; color: #666; z-index: 1000;">
    <strong> {{ str_pad($currentPage, 2, '0', STR_PAD_LEFT) }} </strong>
</div>
</div>



{{-- PAGE 2: Contents and Scope of Work --}}
<div class="page">

 <div class="content-area">
     
    
    <table class="table" style="width: 100%;">
        <thead>
            <tr>
                <th width="5%">SL.NO</th>
                <th width="20%">TRADEMARK</th>
                <th width="10%">CLASS</th>
                <th width="65%">DESCRIPTION</th>
            </tr>
        </thead>
@php
$groupedDetails = $quotation->quotationDetails->groupBy(function ($item) {
    return ($item->trademark->name ?? $item->trademark->trademark ?? 'N/A') . '|' .
           ($item->class->class_name ?? $item->class->name ?? 'N/A') . '|' .
           ($item->class_description ?? '');
});
@endphp
        <tbody>
     @forelse($groupedDetails as $key => $items)
@php
    [$trademarkName, $className, $description] = explode('|', $key);
@endphp

<tr>
    <td class="center">{{ $loop->iteration }}.</td>
    <td>{{ $trademarkName }}</td>
    <td class="center">{{ $className }}</td>
    <td>{{ $description }}</td>
</tr>

@empty
<tr>
    <td colspan="4" class="center">No trademark details available.</td>
</tr>
@endforelse
        </tbody>
    </table>

    <div class="section-title white">CONTENTS</div>
    
   <div style="margin:5px 0 10px 1px; font-size:16px; ">

<table width="100%">
<tr>

<td width="50%" valign="top">

    <table>
       <tr>
    <td width="30" style="vertical-align: middle;">
        <img src="{{ public_path('images/logo.png') }}" width="30">
    </td>
    <td style="vertical-align: middle;">
        Scope of Work
    </td>
</tr>

        <tr>
             <td width="30" style="vertical-align: middle;">
        <img src="{{ public_path('images/logo.png') }}" width="30">
    </td>
    <td style="vertical-align: middle;">Fees Schedule</td>
        </tr>

        <tr>
             <td width="30" style="vertical-align: middle;">
        <img src="{{ public_path('images/logo.png') }}" width="30">
    </td>
    <td style="vertical-align: middle;">Required Documents</td>
        </tr>
    </table>

</td>

<td width="50%" valign="top">

    <table>
        <tr>
            <td width="30" style="vertical-align: middle;">
        <img src="{{ public_path('images/logo.png') }}" width="30">
    </td>

     @if($hasUAE && !$hasNonUAE)
     <td style="vertical-align: middle;">Protection Period </td>
@else
    <td style="vertical-align: middle;">Protection Period for GCC </td>
@endif
        </tr>

        <tr>
             <td width="30" style="vertical-align: middle;">
        <img src="{{ public_path('images/logo.png') }}" width="30">
    </td>
    <td style="vertical-align: middle;">About Us</td>
        </tr>
    </table>

</td>

</tr>
</table>

<div style="margin-top:5px;">
Thank you for this opportunity and we look forward to your valued confirmation.
</div>

</div>
    
    <div class="section-title">SCOPE OF WORK</div>
    
    <div class="stage-container">
        <div class="stage-item">
             
            <div class="stage-number"><img src="{{ public_path('images/logo.png') }}" width="25" style="vertical-align: middle;">STAGE 1</div>
            <div class="stage-content">Trademark Search </div>
        </div>
        
        <div class="stage-item">
            <div class="stage-number"><img src="{{ public_path('images/logo.png') }}" width="25" style="vertical-align: middle;">STAGE 2</div>
            <div class="stage-content">
                <strong>Filing of Application</strong>
                 <ul>
            <li>Application submission</li>
            <li>Waiting for the initial decision</li>
           @if($hasUAE && !$hasNonUAE)
    <li>Official Gazette Publication (30 days)</li>
@else
    <li>Official Gazette Publication</li>
@endif
        </ul>
            </div>
        </div>
        
        <div class="stage-item">
            <div class="stage-number"><img src="{{ public_path('images/logo.png') }}" width="25" style="vertical-align: middle;">STAGE 3</div>
            <div class="stage-content">
                <strong>Final Registration</strong>
                <p style="margin:5px 0 0 0; font-size:15px; ">
                    If no objections are raised within the specified days following the 
                    publication in the Official Gazette, the trademark will be eligible for 
                    registration. The final payment must be made to the government to 
                    receive the registration certificate.
                </p>
            </div>
    </div>
 </div>
@php $currentPage++; @endphp
<div style="position: absolute; bottom: -5px; right: 110px; font-size: 11px; color: #666; z-index: 1000;">
    <strong> {{ str_pad($currentPage, 2, '0', STR_PAD_LEFT) }} </strong>
</div>

 </div>
  </div>
  


{{-- PAGE 3: Fees Schedule --}}
@if($hasUAE && ($quotation->fast_track ?? 'No') != 'Yes')
<div class="page">
    <div class="content-area">
        <div class="section-title white">FEES SCHEDULE – REGULAR APPLICATION</div>
        
        <table class="fees-table" style="width: 100%; font-size: 14px;">
            <thead>
                 <tr>
                    <th width="25%">Assignment</th>
                    <th width="15%">Government Fee(AED)</th>
                    <th width="15%">Professional  Fee (AED)</th>
                    <th width="15%">5% VAT in Professional Fee (AED)</th>
                    <th width="15%">Total amount per Trademark (AED)</th>
                    <th width="15%">Payment Terms</th>
                 </tr>
            </thead>
            <tbody>
                
                <!-- STAGE 1 – Search for the trademark -->
                <tr>
                    <td colspan="6" style="font-weight: bold; text-align: left; background-color: #e8f4f8;">
                        <center>STAGE 1 – Search for the trademark</center>
                    </td>
                </tr>
                
                @if(isset($fees['stage1']['activities']) && is_array($fees['stage1']['activities']) && count($fees['stage1']['activities']) > 0)
                    @foreach($fees['stage1']['activities'] as $index => $activity)
                    <tr>
                        <td>Official Search<br>(One trademark for search in one class)</td>
                        <td class="right">{{ number_format($activity['government'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['service'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['vat'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['total'], $currencyDecimals) }}</td>
                        <td>Before conducting the search – 100% advance payable</td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="center">No stage 1 activities available</td>
                    </tr>
                @endif
                
                <tr style="background-color: #f2f2f2;">
                    <td colspan="5" style="text-align: right; font-weight: bold;">STAGE 1 TOTAL</td>
                    <td class="right">{{ number_format($fees['stage1']['total'] ?? 0, $currencyDecimals) }}</td>
                </tr>

                <!-- STAGE 2 – Filing an application up to Registration -->
                <tr>
                    <td colspan="6" style="font-weight: bold; text-align: left; background-color: #e8f4f8;">
                       <center> STAGE 2 – Filing an application up to Registration</center>
                    </td>
                </tr>
                
                @if(isset($fees['stage2_initial']['activities']) && is_array($fees['stage2_initial']['activities']) && count($fees['stage2_initial']['activities']) > 0)
                    @foreach($fees['stage2_initial']['activities'] as $activity)
                    <tr>
                        <td>Initial filing payment</td>
                        <td class="right">{{ number_format($activity['government'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['service'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['vat'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['total'], $currencyDecimals) }}</td>
                        <td>Before payable at the time of filing – 100% advance</td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="center">No initial filing activities available</td>
                    </tr>
                @endif
                
                @if(isset($fees['stage2_final']['activities']) && is_array($fees['stage2_final']['activities']) && count($fees['stage2_final']['activities']) > 0)
                    @foreach($fees['stage2_final']['activities'] as $activity)
                    <tr>
                        <td>Final payment (Govt) for registering the mark and certificate – if no opposition</td>
                        <td class="right">{{ number_format($activity['government'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['service'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['vat'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['total'], $currencyDecimals) }}</td>
                        <td>After getting the acceptance 03-04 Months – wait for the 30 days publication period to get over – at the time of successfully passing</td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="center">No final filing activities available</td>
                    </tr>
                @endif
                
                <tr style="background-color: #f2f2f2; font-weight: bold;">
                    <td colspan="4" style="text-align: left;">
                        Total Registration cost with search including VAT 
                        (For one trademark in one class in smooth registration)
                    </td>
                    <td class="right">
                       {{ number_format($grandTotal ?? 0, $currencyDecimals) }}
                    </td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <!-- @if(isset($hasUAE) && $hasUAE && isset($uaeCountries) && is_array($uaeCountries) && count($uaeCountries) > 0)
        <div style="margin-top: 30px;">
            <div class="section-title white">UAE COUNTRY DETAILS</div>
            
            @foreach($uaeCountries as $country)
            <div class="note-box" style="margin-top: 15px; background-color: #e8f4f8; border-left: 4px solid #2980b9;">
                <p style="margin: 0; font-size: 13px; line-height: 1.4;">
                    <strong>{{ $country['name'] }}:</strong> 
                    @if(!empty($country['description']))
                        {{ $country['description'] }}
                    @else
                        No description available.
                    @endif
                </p>
                @if(!empty($country['timeframe']))
                <p style="margin: 5px 0 0 0; font-size: 12px; color: #555;">
                    <strong>Time Frame:</strong> {{ $country['timeframe'] }}
                </p>
                @endif
            </div>
            @endforeach
        </div>
        @endif -->

        @php $currentPage++; @endphp
        <div style="position: absolute; bottom: -5px; right: 110px; font-size: 11px; color: #666; z-index: 1000;">
            <strong> {{ str_pad($currentPage, 2, '0', STR_PAD_LEFT) }} </strong>
        </div>
    </div>
</div>
@endif


@if($hasUAE && ($quotation->fast_track ?? 'No') == 'Yes')
<div class="page">
    <div class="content-area">
        <div class="section-title white">FEES SCHEDULE- FAST TRACK APPLICATION</div>
        
        <table class="fees-table" style="width: 100%; font-size: 14px;">
            <thead>
                 <tr>
                    <th width="20%">Assignment</th>
                    <th width="15%">Government Fees (AED)</th>
                    <th width="13%">Professional Fee (AED)</th>
                    <th width="13%">5% VAT in Professional charges (AED)</th>
                    <th width="13%">Total amount per Trademark (AED)</th>
                    <th width="26%">Payment Terms</th>
                 </tr>
            </thead>
            <tbody>
                
                <!-- STAGE 1 – Search for the trademark -->
                <tr>
                    <td colspan="6" style="font-weight: bold; text-align: left; background-color: #e8f4f8;">
                        <center>STAGE 1 – Search for the trademark</center>
                    </td>
                </tr>
                
                @if(isset($fees['stage1']['activities']) && is_array($fees['stage1']['activities']) && count($fees['stage1']['activities']) > 0)
                    @foreach($fees['stage1']['activities'] as $index => $activity)
                    <tr>
                        <td>Official Search<br>(One trademark for search in one class)</td>
                        <td class="right">{{ number_format($activity['government'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['service'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['vat'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['total'], $currencyDecimals) }}</td>
                        <td>01-02 Working days</td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="center">No stage 1 activities available</td>
                    </tr>
                @endif
                
                <tr style="background-color: #f2f2f2;">
                    <td colspan="5" style="text-align: right; font-weight: bold;">STAGE 1 TOTAL</td>
                    <td class="right">{{ number_format($fees['stage1']['total'] ?? 0, $currencyDecimals) }}</td>
                </tr>

                <!-- STAGE 2 – Filing an application up to Registration (Fast track) -->
                <tr>
                    <td colspan="6" style="font-weight: bold; text-align: left; background-color: #e8f4f8;">
                       <center>STAGE 2 – Filing an application up to Registration (Fast track)</center>
                    </td>
                </tr>
                
                <!-- Filing a trademark application in one class -->
                @if(isset($fees['stage2_initial']['activities']) && is_array($fees['stage2_initial']['activities']) && count($fees['stage2_initial']['activities']) > 0)
                    @foreach($fees['stage2_initial']['activities'] as $activity)
                    <tr>
                        <td>Filing a trademark application in one class</td>
                        <td class="right">{{ number_format($activity['government'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['service'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['vat'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['total'], $currencyDecimals) }}</td>
                        <td>Upon meeting all required document criteria, the initial filing will be completed within 2–3 working days, and the decision will be issued within 24 hours</td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="center">No filing activities available</td>
                    </tr>
                @endif
                
                <!-- Publication in official gazette -->
                @if(isset($fees['stage2_publication']['activities']) && is_array($fees['stage2_publication']['activities']) && count($fees['stage2_publication']['activities']) > 0)
                    @foreach($fees['stage2_publication']['activities'] as $activity)
                    <tr>
                        <td>Publication in official gazette</td>
                        <td class="right">{{ number_format($activity['government'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['service'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['vat'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['total'], $currencyDecimals) }}</td>
                        <td>30 days mandatory publication period</td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="center">No publication activities available</td>
                    </tr>
                @endif

                <!-- Registration of a trademark in one class -->
                @if(isset($fees['stage2_final']['activities']) && is_array($fees['stage2_final']['activities']) && count($fees['stage2_final']['activities']) > 0)
                    @foreach($fees['stage2_final']['activities'] as $activity)
                    <tr>
                        <td>Registration of a trademark in one class</td>
                        <td class="right">{{ number_format($activity['government'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['service'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['vat'], $currencyDecimals) }}</td>
                        <td class="right">{{ number_format($activity['total'], $currencyDecimals) }}</td>
                        <td>The final payment will be due upon successful completion of the publication stage in the UAE</td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="center">No registration activities available</td>
                    </tr>
                @endif
                
                <!-- Grand Total -->
                @php
                    $fastTrackGrandTotal = ($fees['stage1']['total'] ?? 0) + 
                                          ($fees['stage2_initial']['total'] ?? 0) + 
                                          ($fees['stage2_publication']['total'] ?? 0) + 
                                          ($fees['stage2_final']['total'] ?? 0);
                @endphp
                
                <tr style="background-color: #f2f2f2; font-weight: bold;">
                    <td colspan="4" style="text-align: left;">
                        Total Registration cost with search including VAT 
                        (For one trademark in one class in smooth registration)
                    </td>
                    <td class="right">
                       {{ number_format($fastTrackGrandTotal, $currencyDecimals) }}
                    </td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        
        @php $currentPage++; @endphp
        <div style="position: absolute; bottom: -5px; right: 110px; font-size: 11px; color: #666; z-index: 1000;">
            <strong> {{ str_pad($currentPage, 2, '0', STR_PAD_LEFT) }} </strong>
        </div>
    </div>
</div>
@endif

{{-- PAGE 4: International Fees Schedule --}}
@if($hasNonUAE)
<div class="page">
    <div class="content-area">
        
        @if(count($countries) > 0)
        <table class="country-table" style="width: 100%; font-size: 14px;">
            <thead>
                <tr>
                    <th width="5%">SL. No</th>
                    <th width="10%">Country</th>
                    <th width="12%">Search ({{ $currency }})</th>
                    <th width="15%">Registration official ({{ $currency }})</th>
                    <th width="12%">Legalization ({{ $currency }})</th>
                    <th width="12%">Total ({{ $currency }})</th>
                    <th width="15%">Time Frame</th>
                </tr>
            </thead>
            <tbody>
                @foreach($countries as $index => $country)
                <tr style="{{ $index % 2 ? 'background-color:#f9f9f9;' : '' }}">
                    <td class="center">{{ $index + 1 }}</td>
                    <td class="center">{{ $country['name'] }}</td>
                    <td class="right">{{ number_format($country['search'], $currencyDecimals) }}</td>
                    <td class="right">{{ number_format($country['registration'], $currencyDecimals) }}</td>
                    <td class="right">{{ number_format($country['legalization'], $currencyDecimals) }}</td>
                    <td class="right">
                        {{ number_format(
                            $country['search'] + 
                            $country['registration'] + 
                            $country['legalization'], $currencyDecimals
                        ) }}
                    </td>
                    <td class="center">{{ $country['timeframe'] }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="7" style="padding: 10px; font-size: 14px; text-align: left;">
                        This is for one trademark in one class in a smooth registration
                    </td>
                </tr>
            </tfoot>
        </table>

        @foreach($countries as $country)
            @if(!empty($country['description']))
            <div class="note-box" style="margin-top: 15px; background-color: #fff3cd; border-left: 4px solid #ffc107;">
                <p style="margin: 0; font-size: 13px; line-height: 1.4;">
                    <strong>{{ $country['name'] }}:</strong> {{ $country['description'] }}
                </p>
            </div>
            @endif
        @endforeach

        @else
            <div class="note-box" style="background-color: #fff3cd; border-left: 4px solid #ffc107;">
                <p style="margin: 0; font-size: 14px;">No country details available for this quotation.</p>
            </div>
        @endif

        @php $currentPage++; @endphp
        <div style="position: absolute; bottom: -5px; right: 110px; font-size: 11px; color: #666; z-index: 1000;">
            <strong> {{ str_pad($currentPage, 2, '0', STR_PAD_LEFT) }} </strong>
        </div>
    </div>
</div>
@endif
{{-- PAGE 5: Required Documents --}}
<div class="page">
     <div class="content-area">
    <div class="section-title white">REQUIRED DOCUMENTS</div>
    
<table class="doc-table">
    {{-- Existing 4 fixed documents --}}
    <tr>
        <td class="icon">
            <img src="{{ public_path('images/logo.png') }}" width="30">
        </td>
        <td class="text">
            Passport, Visa, and Emirates ID copies of the applicant (for UAE-based firms) / Passport copy only (for foreign-based firms)
        </td>
    </tr>

    <tr>
        <td class="icon">
            <img src="{{ public_path('images/logo.png') }}" width="30">
        </td>
        <td class="text">
            Digital copy of the logo in JPEG format (black & white)
        </td>
    </tr>

    <tr>
        <td class="icon">
            <img src="{{ public_path('images/logo.png') }}" width="30">
        </td>
        <td class="text">
            Trade License copy of the applicant company (for UAE-based firms) / Certificate of Incorporation (for foreign-based firms)
        </td>
    </tr>

    <tr>
        <td class="icon">
            <img src="{{ public_path('images/logo.png') }}" width="30">
        </td>
        <td class="text">
            TRN Certificate (for UAE-based firms)
        </td>
    </tr>

    {{-- ✅ Dynamic Required Documents --}}
    @foreach($requiredDocuments as $doc)
        <tr>
            <td class="icon">
                <img src="{{ public_path('images/logo.png') }}" width="30">
            </td>
            <td class="text">
                {{ $doc }}
            </td>
        </tr>
    @endforeach
</table>
    @if(($quotation->fast_track ?? 'No') == 'Yes')

<div class="note-box">
    <span class="note-title">Note 1:</span>
    <strong>Power of Attorney – UAE-based Applicants</strong><br>
    Where the applicant is domiciled in the United Arab Emirates, a notarized Power of Attorney (POA) is required for the purpose of trademark filing and prosecution. Our office shall prepare and provide the draft POA in the prescribed format. The notarization charges shall be borne by the applicant and invoiced on an actual cost basis.
</div>

<div class="note-box">
    <span class="note-title">Note 2:</span>
    <strong>Power of Attorney – Foreign Applicants</strong><br>
    Where the applicant is an individual or legal entity incorporated outside the United Arab Emirates, the Power of Attorney must undergo full legalization (including notarization, attestation by the relevant authorities in the country of origin, and consular legalization before the concerned UAE/GCC Embassy). All costs associated with notarization, legalization, and attestation shall be borne by the applicant and charged on an actual cost basis.
</div>

@else

<div class="note-box">
    <span class="note-title">Note 1:</span>
    If the applicant is in UAE, Notarized Power of Attorney required. The notarization cost shall be paid on actual basis.
</div>

<div class="note-box">
    <span class="note-title">Note 2:</span>
    If the applicant or the applicant company is based in a foreign country, super legalization of the power of attorney will be required. The associated costs will be billed on an actual basis.
</div>

@endif
    
    <div class="section-title" style="margin-top: 30px;">PAYMENT TERMS</div>
    
 <ul class="terms-list">
    @forelse($paymentTerms as $term)
        <li>{{ $term }}</li>
    @empty
        <li>No payment terms available.</li>
    @endforelse
</ul>
     @php $currentPage++; @endphp
<div style="position: absolute; bottom: -5px; right: 110px; font-size: 11px; color: #666; z-index: 1000;">
    <strong> {{ str_pad($currentPage, 2, '0', STR_PAD_LEFT) }} </strong>
</div>
</div>
</div>
{{-- PAGE 6: Protection Period --}}
<div class="page">

 @if($hasUAE && !$hasNonUAE)
  <div class="section-title white">PROTECTION PERIOD FOR UAE </div>
    <br>
    <p style=" font-size: 16px;">The certificates are valid for 10 years and can be renewed for the same period.</p>
    
    <div class="disclaimer">
        <strong>Disclaimer:</strong>  A trademark registration is valid for 10 years from the date of filing the application and 
         it is renewable for similar periods. Please be informed that the proposed quote include  "Professional and Governmental charges.
        UAE adopts a single filing system; therefore, a separate  application should be filed with respect to each trademark and each class 
        of goods / services. The  time span for completing the registration formalities ranges from 05 to 06 months in the normal  course of events. Naturally,
        in the case of any technical inspection requirement by the Trademark Office or any  opposition against the trademark, the procedure would be longer. 
All costs quoted in this proposal are non-refundable under any circumstances from  the confirmation of the same. These charges apply only if the application proceeds normally to
  registration without significant objections from authorities or opposition from third parties. The  estimated time frames and document requirements are based on our experience with 
  similar  services. They may vary according to the Ministry’s schedule and updated requirements. Please be  aware that the acceptance, refusal, or objection of the trademark application 
  depends on the  Examiner’s assessment at the Ministry. The Examiner holds full discretion to reject or issue office  actions for descriptive, generic, geographic, or otherwise unregistrable
   trademarks in accordance  with Federal Decree Law No. 36 of 2021 regarding trademarks. We Aieque Trademark Services L.L.C.  cannot be held responsible for the Examiner’s decision, as they are
    the final authority on such  matters. Our quoted prices do not include VAT or any other government-imposed levies or taxes.  These will be charged as applicable at the time of billing, regardless
     of when the purchase order  was placed. There will only be an additional cost if there are any hindrances occurred not only  limited in the procedure like opposition, And grievances, Or make an amendment 
     at the request of  the examination department responding to official action, attestation, and translation. We will first  advise you if there is any; together with an estimate of the additional costs before we proceed.


</div>
 @else
    <div class="section-title white">PROTECTION PERIOD FOR GCC</div>
    <br>
    <p style=" font-size: 16px;">The certificates are valid for 10 years and can be renewed for the same period.</p>
    
    <div class="disclaimer">
        <strong>Disclaimer:</strong>  A trademark registration in Oman, Qatar, Bahrain, and Kuwait is valid for ten (10) years
         from the filing date, while in Saudi Arabia it is valid for ten (10) Hijri years (approximately 9 years and 8 months Gregorian),
        and may be renewed for similar periods upon payment of the prescribed renewal fees. As the GCC follows a national filing system,
        a separate application must be filed for each trademark and for each class of goods/services in every country. Our quotation includes
        both professional fees and official government charges for standard filing and registration procedures. The estimated timeframe for 
        completion ranges from 06 to 14 months, depending on the jurisdiction, examination process, and publication requirements. Please note
         that all quoted fees are non-refundable once the filing process has commenced and apply only if the application proceeds without objections 
         or third-party opposition. Any additional work arising from office actions, objections, opposition proceedings, amendments, appeals, translation, 
         or attestation will be subject to separate charges, and we will notify you in advance before proceeding. VAT and any other government-imposed taxes
          are not included and will be charged as applicable at the time of invoicing. Kindly note that acceptance or refusal of a trademark application
           is solely at the discretion of the respective Trademark Office, and registration cannot be guaranteed, as decisions are based on the examiner’s
            assessment under the applicable trademark laws.

</div>
@endif
@php $currentPage++; @endphp
<div style="position: absolute; bottom: -5px; right: 110px; font-size: 11px; color: #666; z-index: 1000;">
    <strong> {{ str_pad($currentPage, 2, '0', STR_PAD_LEFT) }} </strong>
</div>
</div>


{{-- PAGE 7: Company Profile Page --}}
<div class="page">
    <div class="content-area">
        <!-- WE STAND FOR Section -->
        <div style="margin-bottom: 5px;">
    
    <div style="font-size: 18px; font-weight: bold; color: #0c4061; margin-bottom: 20px;">
        WE STAND FOR
    </div>

    <table width="100%" style="border-collapse: collapse;">
        <tr>
            
            <td width="33%" style="vertical-align: top; padding-right: 15px;">
                <img src="{{ public_path('images/mission.png') }}" 
         style="width:30px; height:auto; margin-bottom:6px;">
                <div style="font-size: 15px; font-weight: bold; color: #0c4061; margin-bottom: 8px;">
                    OUR MISSION
                </div>
                <div style="font-size: 13.5px; line-height: 1; color: #333;">
                    To provide the highest level of efficient, quality and personalized professional service on a proactive basis. To provide qualitative solutions that assists our clients at every stage of development to achieve their business targets.
                </div>
            </td>

            <td width="33%" style="vertical-align: top; padding-right: 15px;">
                   <img src="{{ public_path('images/vision.png') }}" 
         style="width:30px; height:auto; margin-bottom:6px;">
                <div style="font-size: 15px; font-weight: bold; color: #0c4061; margin-bottom: 8px;">
                    OUR VISION
                </div>
                <div style="font-size: 13.5px; line-height: 1; color: #333;">
                    To remain as the top recognized firms in UAE within the corporate world, providing business solutions based on extensive research, with special emphasis on the convenience and absolute satisfaction of our clients.
                </div>
            </td>

            <td width="33%" style="vertical-align: top;">
                  <img src="{{ public_path('images/values.png') }}" 
         style="width:30px; height:auto; margin-bottom:6px;">
                <div style="font-size: 15px; font-weight: bold; color: #0c4061; margin-bottom: 8px;">
                    OUR VALUES
                </div>
                <div style="font-size: 13.5px; line-height: 1; color: #333;">
                    <strong>Sensitivity</strong> – To keep our clients and ourselves up-to-date and sensitive to the business environment. Total Commitment and Excellence – to be up-to-date on expertise and the highest technical standards.
                </div>
            </td>

        </tr>
    </table>

</div>
        
        <!-- SPECIALITY PRACTICES Section -->
       <div style="margin-bottom: 30px;">
    
    <div style="font-size: 18px; font-weight: bold; color: #0c4061; margin-bottom: 20px;">
        SPECIALITY PRACTICES
    </div>

    <table width="100%" style="border-collapse: collapse;font-size: 13.5px;">

        <tr>

            <!-- Column 1 -->
            <td width="25%" style="vertical-align: top; padding:15px; background:#d6eef7;">
                <strong>TRADEMARK</strong><br><br>
                Trademark registration services in United Arab Emirates and other countries across the globe
            </td>

            <!-- Column 2 -->
            <td width="25%" style="vertical-align: top; padding:15px; background:#f5f5f5;">
                <strong>COPYRIGHT & PATENT</strong><br><br>
                Copyright registration services in UAE, GCC and other countries
            </td>

            <!-- Column 3 -->
            <td width="25%" style="vertical-align: top; padding:15px; background:#d6eef7;">
                <strong>BUSINESS ATTESTATION SERVICES</strong><br><br>
                All kinds of Business documentation services
            </td>

            <!-- Column 4 -->
            <td width="25%" style="vertical-align: top; padding:15px; background:#f5f5f5;">
                <strong>BUSINESS SERVICES</strong><br><br>
               <li>Business Transaction Support</li>
                <li>Business Setup and Company Formation Services</li>
                <li>Mainland (LLC) All Major Free Zones in the UAE</li>
            </td>

        </tr>

    </table>

</div>
        
        <!-- OUR FOCUS and OUR REACH Two Column Layout -->
<div style="margin-bottom: 30px;">

    <div style="font-size: 18px; font-weight: bold; color: #0c4061; margin-bottom: 5px;">
        OUR FOCUS
    </div>

 <table width="100%" style="border-collapse: collapse;">

    <tr>
        <!-- Column 1 -->
        <td width="50%" style="padding:10px; vertical-align: top;">
            <div style="font-size:15px; line-height:1;">
                Up-to-Date with markets changes and amendments in guidelines
            </div>
        </td>

        <!-- Column 2 -->
        <td width="50%" style="padding:10px; vertical-align: top;">
            <div style="font-size:15px; line-height:1;">
                AIEQUE provides a single point-of-contact for registration across the globe
            </div>
        </td>
    </tr>

    <!-- Row for centered image -->
   <tr>
    <td colspan="2" style="padding:5px; text-align:left;">
        <img src="{{ public_path('images/our-focus.png') }}" 
             style="width:70px; height:auto; margin-left:250px;">
    </td>
</tr>

    <tr>
        <!-- Column 1 -->
       <td style="padding:1px 10px; vertical-align: top;">
            <div style="font-size:15px; line-height:1;">
                Consistency in the services delivered
            </div>
        </td>

        <!-- Column 2 -->
        <td style="padding:1px 10px; vertical-align: top;">
            <div style="font-size:15px; line-height:1;">
                Experts in the field who closely monitor and evaluate each client enquiries and requirements
            </div>
        </td>
    </tr>

</table>

</div>
            
            <!-- OUR REACH Column -->
            <div style="flex: 1;">
                <div style="font-size: 18px; font-weight: bold; color: #0c4061; margin-bottom: 5px;">OUR REACH</div>
                
                <div style="margin-bottom: 2px;">
                    <div style="font-size: 13.5px; line-height: 1;">We provide services across the globe</div>
                   <div style="margin-left: 500px; margin-top: -1000px;">
    <img src="{{ public_path('images/glob.png') }}" 
         style="width:159px; height:auto;">
</div>
                </div>

                

   
                
                <!-- Contact Table -->
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style=" padding: 8px; border: 1px solid #999; font-weight: bold; text-align: center; font-size: 13.5px;">Name</th>
                            <th style=" padding: 8px; border: 1px solid #999; font-weight: bold; text-align: center; font-size: 13.5px;">Designation</th>
                            <th style=" padding: 8px; border: 1px solid #999; font-weight: bold; text-align: center; font-size: 13.5px;">Mobile</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="padding: 8px; border: 1px solid #999;">{{$userName}}&nbsp;</td>
                            <td style="padding: 8px; border: 1px solid #999;">{{$userDesignation}}&nbsp;</td>
                            <td style="padding: 8px; border: 1px solid #999;">{{$userMobile}}&nbsp;</td>
                        </tr>
                    </tbody>
                </table>

   
            
@php $currentPage++; @endphp
<div style="position: absolute; bottom: -5px; right: 110px; font-size: 11px; color: #666; z-index: 1000;">
    <strong> {{ str_pad($currentPage, 2, '0', STR_PAD_LEFT) }} </strong>
</div>
</div>
    
        </div> 
      
    
        
        <!-- Footer Copyright -->
         
       
    <!-- </div>
</div> -->
    
  
    


</body>
</html>


