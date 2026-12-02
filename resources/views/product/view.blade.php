@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Product Detail</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                
                 
                 
                  <div class="row">
                  <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                    <p class="card-description">
                  <img src="{{url('/uploads/product/'.$product->pro_image) }}" alt="" width="150px" height="150px">
                  </p>

                    </div>

                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                    <p class="card-description">

                  </p>
                  <lable>Current Status:</lable>
                  <?php  
                                        $stat = $product->status;
                                        if ($stat=='0'||$stat==null) { ?>

                                            <img src="{{url('/uploads/images/disable.png') }}" alt="" width="30px" height="30px">
 <a href="{{url('product-active/'.$product->id)}}" class="btn btn-success">Active</a>
                                       <?php }else{ ?>

                                        <img src="{{url('/uploads/images/enable.png') }}" alt="" width="30px" height="30px">
                                          <a href="{{url('product-deactive/'.$product->id) }}" class="btn btn-danger">Deactive</a>

                    </div>
                    <?php  }
                                        ?>
                  </div>
                     
            <hr>
            <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr>
                 
                          <th>Unit</th>
                          <th>Rate</th>
                          <th>Minimum Rate</th>
                          <th>Base Unit</th>
                          <th>Convert Qty</th>
                          <th>Available Stock</th>
                        
                        </tr>
                      </thead>
                      <tbody>
                      @foreach($product->productDetail as $detail)
                    <tr>
                    <td>{{ $detail->name}}</td>
                    <td>{{ $detail->price}}</td>
                    <td>{{ $detail->minimum_rate}}</td>
                    <td>{{ $detail->base_unit}}</td>
                    <td>{{ $detail->convert_qty}}</td>
                    <td>{{ $detail->op_stock}}</td>
                  
                                       </tr>
                                       @endforeach
                                       </tbody>
                                       </table>

                  <!-- <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr>
                          <th></th>
                          <th>Base Unit</th>
                          <th>Convertable Qty</th>

                        </tr>
                      </thead>
                      <tbody>
                    <tr>
                    <form action="{{ url('product/update/unit1') }}" method="post">
                    @csrf
                      <input type="hidden" name="product_id" value="{{$product->id}}">
                    <td><input type="checkbox" class="form-control"  name="if_base_unit"  checked="checked"  onclick="return false;" /></td>
                    <td>    <select class="form-control form-control-lg" id="base_unit_id" name="base_unit_id" required="true">
                          @foreach($unit as $uni)
                          @if($uni->id==$product->base_unit_id)
                      <option selected value="{{$uni->id}}">{{$uni->name}}</option>
                      @else 
                       <option value="{{$uni->id}}">{{$uni->name}}</option>
                      @endif
                   @endforeach
                       </select>  </td>
                       <td>  <input type="text" class="form-control" value="1" name="base_unit_qty"  readonly  /></td>
                                       </tr>
                                       <tr>
                                       
                                            <td>Rate</td>
                          <td>Minimum Rate</td>
                          <td>Barcode</td>
                                       </tr>
                    <tr>

                    <td>  <input type="number" class="form-control" placeholder="0.00" name="price" value="{{$product->price}}" step="any" step="any" /></td>
                       <td>  <input type="number" class="form-control" placeholder="0.00" name="base_unit_discount" value="{{$product->base_unit_discount}}" step="any"  /></td>
                       <td>  <input type="text" class="form-control"  name="base_unit_barcode"  value="{{$product->base_unit_barcode}}"  /></td>
                     </tr>
                    
                    <tr>
                      <td></td>
                    <td>  <button type="submit" class="btn btn-minier btn-warning btn-edit"><i class="fa fa-edit"></i>Update</button></td>
                     <td></td>
                     </form>
                  </tr>
                   
                      </tbody>
                    </table>
                  </div>

                                       <hr>
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr>
                          <th></th>
                          <th>Second Unit</th>
                          <th>Convertable Qty</th>
                      
                         
                        </tr>
                      </thead>
                      <tbody>
                    <tr>
                    <form action="{{ url('product/update/unit2') }}" method="post">
                    @csrf
                    <input type="hidden" name="product_id" value="{{$product->id}}">
                      <td>
                    @if($product->second_unit_id>0)
                      <input type="checkbox" class="form-control"  name="if_second_unit" checked="checked"  /></td>
                      @else
                      <input type="checkbox" class="form-control"  name="if_second_unit"  /></td>
                      @endif

                      <td>   
                         <select class="form-control form-control-lg" id="second_unit_id" name="second_unit_id" >
       
                     
                      @if($product->second_unit_id>0)
                      @foreach($unit as $uni)
                      @if($uni->id==$product->second_unit_id)
                      <option selected value="{{$uni->id}}">{{$uni->name}}</option>
                      @else
                      <option value="{{$uni->id}}">{{$uni->name}}</option>
                      @endif
                      @endforeach
                      @else
                      @foreach($unit as $uni)
                      <option value="{{$uni->id}}">{{$uni->name}}</option>
                      @endforeach
                      @endif
                      
               
                       </select>  </td>

                       <td>  <input type="text" class="form-control"  name="second_unit_qty"  value="{{$product->second_unit_qty}}"  /></td>
                                       </tr>
                                       <tr>
                                            <td>Rate</td>
                          <td>Minimum Rate</td>
                          <td>Barcode</td>
                                       </tr>
                    <tr>
                    <td>  <input type="number" class="form-control" placeholder="0.00" name="second_unit_price"  value="{{$product->second_unit_price}}" step="any" /></td>
                       <td>  <input type="number" class="form-control" placeholder="0.00" name="second_unit_discount"  value="{{$product->second_unit_discount}}" step="any" /></td>
                       <td>  <input type="text" class="form-control"  name="second_unit_barcode"  value="{{$product->second_unit_barcode}}"  /></td>
                     </tr>
                    
                    <tr>
                      <td></td>
                    <td>  <button type="submit" class="btn btn-minier btn-warning btn-edit"><i class="fa fa-edit"></i></button>
                    <a class="btn btn-danger" href=""><i class="fa fa-trash"></i> </a>
                  </td>
                     <td></td>
                     </form>
                  </tr>
                   
                      </tbody>
                    </table>
                  </div>



                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr>
                          <th></th>
                          <th>Third Unit</th>
                          <th>Convertable Qty</th>
                      
                         
                        </tr>
                      </thead>
                      <tbody>
                    <tr>
                    <form action="{{ url('product/update/unit3') }}" method="post">
                    @csrf
                    <input type="hidden" name="product_id" value="{{$product->id}}">
                    <td>
                    @if($product->third_unit_id>0)
                      <input type="checkbox" class="form-control"  name="if_third_unit" checked="checked"  required="true"/>
                      @else
                      <input type="checkbox" class="form-control"  name="if_third_unit" required="true"  />
                      @endif
                    </td>
                      <td>    
                        <select class="form-control form-control-lg" id="third_unit_id" name="third_unit_id" >
                        @if($product->third_unit_id>0)
                      @foreach($unit as $uni)
                      @if($uni->id==$product->third_unit_id)
                      <option selected value="{{$uni->id}}">{{$uni->name}}</option>
                      @else
                      <option value="{{$uni->id}}">{{$uni->name}}</option>
                      @endif
                      @endforeach
                      @else
                      @foreach($unit as $uni)
                      <option value="{{$uni->id}}">{{$uni->name}}</option>
                      @endforeach
                      @endif

                     
                       </select>  </td>
                       <td>  <input type="text" class="form-control"  name="third_unit_qty"  value="{{$product->third_unit_qty}}"  /></td>
                                       </tr>
                                       <tr>
                                            <td>Rate</td>
                          <td>Minimum Rate</td>
                          <td>Barcode</td>
                                       </tr>
                    <tr>
                   
                    <td>  <input type="number" class="form-control" placeholder="0.00" name="third_unit_price"  value="{{$product->third_unit_price}}" step="any" /></td>
                       <td>  <input type="number" class="form-control" placeholder="0.00" name="third_unit_discount"  value="{{$product->third_unit_discount}}" step="any" /></td>
                       <td>  <input type="text" class="form-control"  name="third_unit_barcode"  value="{{$product->third_unit_barcode}}"  /></td>
                     </tr>
                    
                    <tr>
                      <td></td>
                    <td>  <button type="submit" class="btn btn-minier btn-warning btn-edit"><i class="fa fa-edit"></i></button>
                    <a class="btn btn-danger" href=""><i class="fa fa-trash"></i> </a>
                  </td>
                     <td> </td>
                                       </form>
                  </tr>
                   
                      </tbody>
                    </table>
                  </div>
 -->

      
                </div>
              </div>
            </div>
            </div>
            </div>
            
@endsection
@section('script')
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
let button = document.querySelector("#myexel");

button.addEventListener("click", e => {
  let table = document.querySelector("#value-table");
  TableToExcel.convert(table);
});
</script>
@endsection
