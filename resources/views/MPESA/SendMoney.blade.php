@include('API.Dashboard.header')


  <div class="page-content">




                <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 text-uppercase fw-bold mb-0">lipa na Mpesa</h4>
                    </div>

                    <div class="text-end">
                        <ol class="breadcrumb m-0 py-0">
                            <li class="breadcrumb-item"><a href="javascript: void(0);">Send Money</a></li>

                            <li class="breadcrumb-item"><a href="javascript: void(0);">Stk</a></li>

                            <li class="breadcrumb-item active">Enter  Phone  number and  amount</li>
                        </ol>
                    </div>
                </div>

  <div class="row">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header border-bottom border-dashed d-flex align-items-center">
                                <h4 class="header-title">MPESA</h4>
                            </div>

                            <div class="card-body">
                                <p class="text-muted">This is a Send Money STK Push form. Please enter your phone number and the amount you wish to send.</p>

                                <form   action="{{ route('pay.initiate') }}"  method="POST">
        @csrf
                                    <div class="mb-3">
                                        <label for="exampleInputEmail1" class="form-label">Phone (0712345678)</label>
                                        <input type="text" class="form-control" name="phone">
                                        {{--  <small id="emailHelp" class="form-text text-muted">We'll never share your email with anyone else.</small>  --}}
                                    </div>
                                    <div class="mb-3">
                                        <label for="exampleInputPassword1" class="form-label">Amount</label>
                                        <input type="number" name="amount" class="form-control" id="exampleInputPassword1" placeholder="Password">
                                    </div>
                                    <div class=" mb-3">
                                        {{--  <div class="form-check">
                                            <input type="checkbox" class="form-check-input" id="checkmeout0">
                                            <label class="form-check-label" for="checkmeout0">Check me out !</label>
                                        </div>  --}}
                                    </div>
                                    <button type="submit" class="btn btn-primary">Submit</button>
                                </form>
                            </div> <!-- end card-body-->
                        </div> <!-- end card-->
                    </div>
  </div>





@include('API.Dashboard.footer')
