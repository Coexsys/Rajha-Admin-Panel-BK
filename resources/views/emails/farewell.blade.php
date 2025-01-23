<!DOCTYPE html>

<head>
	<title>Coexsys |Farewell and Thank You Mail</title>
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
				Dear Admin <strong>{{$userDetails['full_name']}}</strong>
				<p style="margin-top: 10px;">We’re sorry to see you go! On behalf of the entire team at Coexsys, I want to extend our sincerest thanks for choosing Coexsys PMS and being a part of our community.</p>

				<p style="margin-top: 10px;">While we're sad to see your account close, we understand that your needs may have evolved, and we genuinely appreciate the opportunity to have supported your business. If you ever change your mind, you can always re-enroll by calling us at  <a href="tel:1-844-COEXSYS"
				style="text-decoration:underline;color:#0000FF;">1-844-COEXSYS</a> or by sending an email to  <a href="mailto:service@coexsys.com"
				style="text-decoration:underline;color:#0000FF;">service@coexsys.com</a>.</p>

				<p style="margin-top: 10px;">We'll be here, ready to assist in any way we can.</p>
				<p style="margin-top: 10px;">Wishing you and your team all the best in your future endeavors. Your feedback and insights have been invaluable to us, and we hope to cross paths again someday.</p>
			</div>
		</div>
		<div class="row" style="width:100%;display: inline-block;">
			<div class="col-md-12" style="width: 100%;float: left;">
				<p style="margin: 0; padding-bottom: 40px; clear: both;">Take care and stay in touch!<br>Best regards,<br>Team Coexsys.</p>
			</div>
		</div>
	</div>
</body>

</html>