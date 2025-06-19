<h2>Hosted payment page redirect</h2>

<p>This update modifies the behavior of the hosted payment page after a credit card (CC) is accepted:</p>

<ol>
  <li>Once a credit card is successfully added, the user is redirected back to the login page.</li>
  <li>After logging in again, the following occurs:</li>
  <ul>
    <li>The subscription is updated with the newly provided credit card.</li>
    <li>The credit card will be charged automatically at the end of the trial period.</li>
    <li>The customer's credit card information will be displayed in the admin dashboard.</li>
  </ul>
</ol>

<p>This flow ensures that users authenticate again before the subscription is finalized, increasing security and data integrity.</p>
