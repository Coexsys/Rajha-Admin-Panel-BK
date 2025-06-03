<!DOCTYPE html>

<head>
	<title>Coexsys | Signup Confirmation</title>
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
				<div id="logo" style="margin-bottom:25px;"><a href="{{ url('/') }}">
				<img style="height: 50px;width: 55%;margin-bottom: 20px;"  src="{{ env('UI_URL', 'http://localhost:3000') }}/images/header_logo.jpg" alt="">

				</a></div>
			</div>
		</div>
		<div class="row" style="width:100%;display: inline-block;">
			<div class="col-md-12" style="width: 100%;float: left;">
				Dear <strong class="margin-bottom-5"
					style="font-weight: 600;color: #333;display: inline-block;">{{ $userDetails['full_name'] }}</strong>,
				<p style="margin: 0; padding-bottom: 40px; clear: both;">
					Thank you for subscribing to <strong class="margin-bottom-5"
						style="font-weight: 600;color: #333;display: inline-block;">Coexsys
						{{ $userDetails['plan_name'] }} Cloud</strong>
				</p>
			</div>
		</div>

		<div class="row" style="width:100%;display: inline-block;">
			<div class="col-md-12" style="width: 100%;float: left;">
				<p style="margin: 0; padding-bottom: 40px; clear: both;">Here are your subscription details:</p>
			</div>
		</div>

		<div class="row" style="width:100%;display: inline-block;">
			<div class="col-md-12" style="width: 100%;float: left;">
				<table bordercolor="#ddd" class="margin-top-20"
					style="margin-top: 20px;width: 100%; margin: 0 0 30px; border-spacing: 0;">
					<tr>
						<td style=" padding: 5px 5px;text-align: left;">Username:</td>
						<td style=" padding: 5px 5px;text-align: left;">{{ $userDetails['user_email'] }}</td>
					</tr>
					<tr>
						<td style=" padding: 5px 5px;text-align: left;">One time Password:</td>
						<td style=" padding: 5px 5px;text-align: left;">{{ $userDetails['OTP'] }}</td>
					</tr>
					<tr>
						<td style=" padding: 5px 5px;text-align: left;">Access Link:</td>
						<td style=" padding: 5px 5px;text-align: left;">
							<a href="{{$userDetails['link']}}"
								style="line-height: 24px; font-size: 15px; font-weight: 600; color: #333; background-color: #e6e6e6; border-radius: 50px; padding: 10px 20px; display: block; text-align: center; margin: 0; max-width: 190px; transition: 0.3s; text-decoration: none !important; outline: none !important;">
								Generate Password
							</a>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<div class="row" style="width:100%;display: inline-block;">
			<div class="col-md-12" style="width: 100%;float: left;">
				<p style="margin: 0; padding-bottom: 40px; clear: both;">Here Your Plan Details:</p>
			</div>
		</div>

		<div class="row" style="width:100%;display: inline-block;">
			<div class="col-md-12" style="width: 100%;float: left;">
				<table bordercolor="#ddd" class="margin-top-20"
					style="margin-top: 20px;width: 100%; margin: 0 0 30px; border-spacing: 0;">
					<tr>
						<td style=" padding: 5px 5px;text-align: left;">Plan you have subscribed:</td>
						<td style=" padding: 5px 5px;text-align: left;">{{ $userDetails['plan_name'] }}</td>
					</tr>
					<tr>
						<td style=" padding: 5px 5px;text-align: left;">Trial Period:</td>
						<td style=" padding: 5px 5px;text-align: left;">{{ $userDetails['trial_remaining_days'] }}  days</td>
					</tr>
					<tr>
						<td style=" padding: 5px 5px;text-align: left;">Trial Expires on:</td>
						<td style=" padding: 5px 5px;text-align: left;">{{ $userDetails['trial_ends_at'] }}</td>
					</tr>
					<tr>
						<td style=" padding: 5px 5px;text-align: left;">Subscription fee:</td>
						<td style=" padding: 5px 5px;text-align: left;">USD {{ $userDetails['plan_price'] }}</td>
					</tr>
					<tr>
						<td style=" padding: 5px 5px;text-align: left;">Billing Cycle:</td>
						<td style=" padding: 5px 5px;text-align: left;">
							{{ $userDetails['interval_unit'] == 'months' ? 'Monthly' : 'Yearly' }} until canceled</td>
					</tr>
					<tr>
						<td style=" padding: 5px 5px;text-align: left;">Next Invoice Date:</td>
						<td style=" padding: 5px 5px;text-align: left;">{{ $userDetails['trial_ends_at'] }}</td>
					</tr>
					<tr>
						<td style=" padding: 5px 5px;text-align: left;">Next Payment will be charged on:</td>
						<td style=" padding: 5px 5px;text-align: left;">{{ $userDetails['trial_ends_at'] }}</td>
					</tr>
				</table>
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