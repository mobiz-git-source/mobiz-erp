@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Day Close View</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
           
                  
                        
                    
                    <div class="row">
                    <br>
                   </div>
                
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
          
        </div>
                 
                    <div class="row">
                        
                        
                        <input type="hidden" value="{{$results->id}}" name="id">
                        
                        
                                             <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                  
                      <tbody>
                      <tr id="">
                           
                           <td class="name">Reference:{{$results->invoice_no}}</td> 
                            <td></td>
</tr>
                        <tr id="">
                           
                           <td class="name">Date:{{$results->in_date}}</td> 
                             <td class="name"> Van:@foreach($results->van as $van) {{$van->name}}@endforeach</td>
</tr>
<tr>
                             <td class="name">User: @foreach($results->user as $user) {{$user->name}}@endforeach</td>
                            <!-- <td class="name">Scheduled:{{$results->scheduled}}</td>  -->
                             <td></td>
                            </tr>
                            <!-- <tr>
                            <td class="name">Visited:{{$results->visited}}</td> 
                            <td class="name">Non Visited:{{$results->scheduled}}</td> 
                            </tr> -->
<!-- <tr>
                            <td class="name">Pending Visit:{{$results->scheduled}}</td> 
                          <td></td>
                         
                      </tr> -->
                      
                      <tr id="">
                           
                          <td class="name">No of Sale:{{$results->no_of_sales}}</td> 
                            <td class="name">Amount of Sale:{{$results->amount_of_sales}}</td> 
                            </tr>
<tr>
                            <td class="name">No of Order:{{$results->no_of_order}}</td> 
                            <td class="name">Amount of Order:{{$results->amount_of_order}}</td> 
                            </tr>
<tr>
                              <td class="name">Collection Cash Amount:{{$results->collection_cash_amount}}</td> 
                                <td class="name">Collection Cheque:{{$results->collection_cheque_amount}} [{{$results->collection_no_of_cheque}}]</td> 
                                </tr>
                                <tr>
                                <td class="name"></td> 
                                <td class="name">Expense:{{$results->expense}}</td>
                         
                      </tr>
                      
                      <tr id="">
                           
                          <td class="name">Cash Deposited:{{$results->cash_deposited}}</td> 
                            <td class="name">Cash Hand Over:{{$results->cash_hand_over}}</td> 
                            </tr>
                            <tr>
                            <td class="name"></td> 
                            <td class="name">Cheque Deposited Amount:{{$results->cheque_deposited_amount}}[{{$results->no_of_cheque_deposited}}]</td> 
                            </tr>
                            <tr>
                            <td class="name">Cheque Hand Over Amount:{{$results->cheque_hand_over_amount}}[{{$results->no_of_cheque_hand_over}}]</td> 
                          <td>Balance Cheque In Hand:{{$results->balance_cash_in_hand}}</td>
                         
                                </tr>
                                <tr>
                                <td class="name">Balance Cheque In Hand:{{$results->cheque_amount_in_hand}}[{{$results->no_of_cheque_in_hand}}]</td> 
                          <td>Balance Cash In Hand:{{$results->balance_cash_in_hand}}</td>
                         
                      </tr>
                      
                      </tbody>
                    </table>
                  </div>
                        
                        


                      </div>

                
             
                    
                    
                    
                  </form>
                  
    
                  
                
            
                </div>
              </div>
            </div>
          </div>
            </div>
               
@endsection
@section('script')

@endsection