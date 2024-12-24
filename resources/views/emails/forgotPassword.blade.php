<!DOCTYPE html>
<html lang="en">
<head>
    <title>Coexsys</title>
</head>
<body style=" background: #f4f4f4; color: #333; line-height: 28px; font-family: raleway, helveticaneue, helvetica neue, Helvetica, Arial, sans-serif; text-transform: none; font-size: 16px;">
    <div id="invoice" style="background: #fff; min-width: 670px; max-width: 900px; padding: 60px; margin: 0 auto 60px; border-radius: 4px;">
        <!-- Header -->
        <div class="row">
            <div class="col-md-6">
                <div id="logo" style="margin-bottom:25px;">
                    <a href="{{ url('/') }}">
                        <img style="height: 50px;width: 55%;margin-bottom: 20px;"  src="{{ env('UI_URL', 'http://localhost:3000') }}/images/header_logo.jpg" alt="">
                    </a>
                </div>
            </div>
        </div>

        <div class="row" style="width:100%;display: inline-block;">
            <div class="col-md-12" style="width: 100%;float: left;">
                Dear <strong class="margin-bottom-5" style="font-weight: 600;color: #333;display: inline-block;">{{ $full_name }}</strong>,
                <p style="margin: 0; padding-bottom: 40px; clear: both;">
                    Click the link below to reset your account password:
                </p>
            </div>
        </div>

        <div class="row" style="width:100%;display: inline-block;">
            <div class="col-md-12" style="width: 100%;float: left;">
                <a href="{{$link}}" style="line-height: 24px; font-size: 15px; font-weight: 600; color: #333; background-color: #e6e6e6; border-radius: 50px; padding: 10px 20px; display: block; text-align: center; margin: 0; max-width: 190px; transition: 0.3s; text-decoration: none !important; outline: none !important;">
                    Reset Password
                </a>
            </div>
        </div>

        <div class="row" style="width:100%;display: inline-block;">
            <div class="col-md-12" style="width: 100%;float: left;">
                <p style="margin: 0; padding-bottom: 40px; clear: both;">
                    Please reply to this email or contact us at <a href="tel:1-844-COEXSYS" style="text-decoration:underline;color:#0000FF;">1-844-COEXSYS</a> for login issues.
                </p>
            </div>
        </div>

        <div class="row" style="width:100%;display: inline-block;">
            <div class="col-md-12" style="width: 100%;float: left;">
                <p style="margin: 0; padding-bottom: 40px; clear: both;">
                    Thank you.<br>Coexsys Customer Service.
                </p>
            </div>
        </div>

        <!-- Footer -->
        {{-- @include('include_footer_mail') --}}
    </div>
</body>
</html>
