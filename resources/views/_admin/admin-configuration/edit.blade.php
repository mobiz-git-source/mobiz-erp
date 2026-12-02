@extends('admin::layouts.layout')
@section('content')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel">
<div class="content-wrapper">
<div class="col-12 grid-margin createtable">
              <div class="card">
                <div class="card-body">
           
                  
                        <div class="row">
                        <div class="col-md-6">
                                 <h4 class="card-title">Update Admin Configuration</h4>
                        </div>
                           <div class="col-md-6 heading">
                             <a href="{{ route('admin.admin-configuration.index') }}" class="backicon"><i class="mdi mdi-backburger"></i></a>
                        </div>
                        <div class="col-md-6">
                        </div>
                    </div>
                    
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
                  <form class="form-sample"  action="{{ route('admin.admin-configuration.update',$admin_configruation->id) }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                          @method('PUT')
                    <div class="row">
                        
 
   

                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Type</label>
                          <div class="col-sm-9">
                        <select class="form-control form-control-lg" id="config_type_id" name="config_type_id">
                          @foreach($configType as $configdata)
                          @if($configdata->id==$admin_configruation->config_type_id)
                          <option selected value="{{$configdata->id}}">{{$configdata->name}}</option>
                          @else
                      <option value="{{$configdata->id}}">{{$configdata->name}}</option>
                      @endif
                   @endforeach
                       </select>
                          
                          </div>
                        </div>
                      </div>
                      
                                        <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Type</label>
                          <div class="col-sm-9">
                        <select class="form-control form-control-lg" id="config_code_id" name="config_code_id">
                          @foreach($configCode as $configdata)
                          @if($configdata->id==$admin_configruation->config_code_id)
                          <option selected value="{{$configdata->id}}">{{$configdata->name}}</option>
                          @else
                      <option value="{{$configdata->id}}">{{$configdata->name}}</option>
                      @endif
                   @endforeach
                       </select>
                          
                          </div>
                        </div>
                      </div>
                   
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label"> Description</label>
                          <div class="col-sm-9">
                            <textarea class="form-control" name="description" >{{$admin_configruation->description}} </textarea>
                         
                          </div>
                        </div>
                      </div>
              


             
          
     

                      </div>

                
                <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Submit<i class="fas fa-save"></i>


</button>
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