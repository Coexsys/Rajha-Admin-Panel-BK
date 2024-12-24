<!DOCTYPE html>

<head>
	<title>Coexsys | Login OTP</title>
</head>

<body style=" background: #f4f4f4;
    color: #333;
    line-height: 28px;
	font-family: raleway, helveticaneue, helvetica neue, Helvetica, Arial, sans-serif;
    text-transform: none;
    font-size: 16px;">
	<div id="invoice" style="background: #fff;
    min-width: 670px;
    max-width: 900px;
    padding: 60px;
    margin: 0 auto 60px;
    border-radius: 4px;">
		<!-- Header -->
		<div class="row">
			<div class="col-md-6">
				<div id="logo" style="margin-bottom:25px;">
					<a href="{{ url('/') }}">
					<img style="height: 50px;width: 55%;margin-bottom: 20px;"  src="{{ env('UI_URL', 'http://localhost:3000') }}/images/header_logo.jpg" alt="">

					</a></div>
			</div>
		</div>
		<div class="row" style="width:100%;display: inline-block;">
			<div class="col-md-12" style="width: 100%;float: left;">
				Dear Subscriber,
				<p style="margin-top: 20px;">Please use the following OTP: <strong>{{  $userDetails['OTP'] }}</strong> to complete sign in.</p>

			</div>
		</div>
		<div class="row" style="width:100%;display: inline-block;">
			<div class="col-md-12" style="width: 100%;float: left;">
				<p style="margin: 0; padding-bottom: 40px; clear: both;">
					Please reply to this email or contact us at <a href="tel:1-844-COEXSYS"
						style="text-decoration:underline;color:#0000FF;">1-844-COEXSYS</a> for login issues.
				</p>
			</div>
		</div>
		<div class="row" style="width:100%;display: inline-block;">
			<div class="col-md-12" style="width: 100%;float: left;">
				<p style="margin: 0; padding-bottom: 40px; clear: both;">Thank you.<br>Coexsys Customer Service.</p>
			</div>
		</div>
	</div>
</body>

</html>