// donate-modal.js – opens a modal to pick PayPal, Stripe or Google Pay and triggers the checkout flow

document.addEventListener('DOMContentLoaded', () => {
  const donateBtn = document.getElementById('donate-button');
  if (!donateBtn) return;

  // Insert modal HTML at end of body
  const modalHtml = `
    <div id="donate-modal" class="donate-modal">
      <div class="donate-modal-content">
        <h3>Choose payment method</h3>
        <ul class="donate-methods">
          <li><button data-method="paypal">PayPal</button></li>
          <li><button data-method="stripe">Stripe (card)</button></li>
          <li><button data-method="googlepay">Google Pay</button></li>
        </ul>
        <button id="donate-close">Close</button>
      </div>
    </div>`;
  document.body.insertAdjacentHTML('beforeend', modalHtml);

  const modal = document.getElementById('donate-modal');
  const closeBtn = document.getElementById('donate-close');

  // Open modal
  donateBtn.addEventListener('click', e => {
    e.preventDefault();
    modal.style.display = 'flex';
  });

  // Close modal
  closeBtn.addEventListener('click', () => {
    modal.style.display = 'none';
  });

  // Clicking outside the content also closes
  modal.addEventListener('click', e => {
    if (e.target === modal) modal.style.display = 'none';
  });

  // Handle method clicks
  modal.querySelectorAll('.donate-methods button').forEach(btn => {
    btn.addEventListener('click', async () => {
      const method = btn.dataset.method;
      // Call the server handler
      const resp = await fetch('/donate-handler.php?method=' + method);
      const data = await resp.json();

      if (method === 'paypal') {
        // Simple redirect to PayPal URL
        window.location.href = data.url;
        return;
      }

      // Stripe (card) and Google Pay share the same session creation
      const stripe = Stripe(data.publishableKey);

      if (method === 'stripe') {
        stripe.redirectToCheckout({ sessionId: data.sessionId });
        return;
      }

      if (method === 'googlepay') {
        // Use Stripe Payment Request API for Google Pay
        const paymentRequest = stripe.paymentRequest({
          country: 'FI',
          currency: 'eur',
          total: { label: 'Donation', amount: data.amount },
          requestPayerName: true,
          requestPayerEmail: true,
        });

        const elements = stripe.elements();
        const prButton = elements.create('paymentRequestButton', { paymentRequest });
        // Insert a temporary container for the button
        const container = document.createElement('div');
        container.id = 'google-pay-button';
        modal.querySelector('.donate-modal-content').appendChild(container);
        prButton.mount('#google-pay-button');
        // Show the Google Pay button only if it can be displayed
        paymentRequest.canMakePayment().then(result => {
          if (!result) {
            container.innerHTML = '<p>Google Pay not available.</p>';
          }
        });
        // When payment is completed, Stripe will handle the redirect automatically
        paymentRequest.on('paymentmethod', ev => {
          stripe.confirmCardPayment(data.sessionId, { payment_method: ev.paymentMethod.id }, { handleActions: false })
            .then(confirmResult => {
              if (confirmResult.error) {
                ev.complete('fail');
              } else {
                ev.complete('success');
                // Redirect to success page (same as Stripe checkout)
                window.location.href = '/donate-success';
              }
            });
        });
      }
    });
  });
});
