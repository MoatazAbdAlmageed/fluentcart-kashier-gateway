/**
 * Kashier Payment Gateway - FluentCart Checkout Handler
 *
 * @package KashierFluentCart
 */

(function ($) {
    'use strict';

    /**
     * Kashier Checkout Handler
     */
    const KashierCheckout = {

        /**
         * Initialize
         */
        init: function () {
            // Listen for FluentCart payment load event
            window.addEventListener('fluent_cart_load_payments_kashier', this.handlePaymentLoad.bind(this));
        },

        /**
         * Handle payment load event
         *
         * @param {Event} e
         */
        handlePaymentLoad: function (e) {
            const submitButton = window.fluentcart_checkout_vars?.submit_button;
            const gatewayContainer = document.querySelector('.fluent-cart-checkout_embed_payment_container_kashier');

            if (!gatewayContainer) {
                console.error('Kashier: Gateway container not found');
                return;
            }

            // Get payment loader from event
            const paymentLoader = e.detail.paymentLoader;

            // Build payment instructions HTML
            const paymentHTML = this.buildPaymentHTML();
            gatewayContainer.innerHTML = paymentHTML;

            // Enable checkout button
            paymentLoader.enableCheckoutButton(submitButton.text);

            // Setup form submission handler
            this.setupFormHandler(paymentLoader);
        },

        /**
         * Build payment HTML content
         *
         * @returns {string}
         */
        buildPaymentHTML: function () {
            return `
                <div class="kashier-payment-info">
                    <div class="kashier-logo">
                        <img src="${kashier_fluentcart_vars.logo_url || ''}" alt="Kashier" style="max-height: 40px;">
                    </div>
                    <div class="kashier-description">
                        <p><strong>Secure Payment via Kashier</strong></p>
                        <p>Pay safely using:</p>
                        <ul class="kashier-payment-methods">
                            <li>💳 Credit/Debit Cards (Visa, Mastercard, Meeza)</li>
                            <li>📱 E-Wallets</li>
                            <li>🏦 Bank Installments</li>
                            <li>✨ valU, Souhoola, Aman</li>
                        </ul>
                        <p class="kashier-security-note">
                            <span class="dashicons dashicons-lock"></span>
                            Your payment information is encrypted and secure
                        </p>
                    </div>
                </div>
            `;
        },

        /**
         * Setup form submission handler
         *
         * @param {Object} paymentLoader
         */
        setupFormHandler: function (paymentLoader) {
            const checkoutForm = document.querySelector('.fluent-cart-checkout-form');

            if (!checkoutForm) {
                return;
            }

            // Override form submission
            checkoutForm.addEventListener('submit', (e) => {
                const selectedPaymentMethod = document.querySelector('input[name="payment_method"]:checked');

                if (selectedPaymentMethod && selectedPaymentMethod.value === 'kashier') {
                    // Prevent default and let FluentCart handle the submission
                    // FluentCart will call our makePaymentFromPaymentInstance method
                    console.log('Kashier: Processing payment...');
                }
            });
        },

        /**
         * Handle iFrame payment mode
         *
         * @param {string} iframeUrl
         */
        handleIframePayment: function (iframeUrl) {
            const modal = this.createIframeModal(iframeUrl);
            document.body.appendChild(modal);

            // Listen for payment completion
            window.addEventListener('message', this.handleIframeMessage.bind(this));
        },

        /**
         * Create iFrame modal
         *
         * @param {string} iframeUrl
         * @returns {HTMLElement}
         */
        createIframeModal: function (iframeUrl) {
            const modal = document.createElement('div');
            modal.className = 'kashier-iframe-modal';
            modal.innerHTML = `
                <div class="kashier-iframe-overlay"></div>
                <div class="kashier-iframe-container">
                    <div class="kashier-iframe-header">
                        <h3>Complete Your Payment</h3>
                        <button class="kashier-iframe-close">&times;</button>
                    </div>
                    <div class="kashier-iframe-body">
                        <iframe
                            src="${iframeUrl}"
                            width="100%"
                            height="600"
                            frameborder="0"
                            allow="payment"
                        ></iframe>
                    </div>
                </div>
            `;

            // Close button handler
            modal.querySelector('.kashier-iframe-close').addEventListener('click', () => {
                this.closeIframeModal(modal);
            });

            // Overlay click handler
            modal.querySelector('.kashier-iframe-overlay').addEventListener('click', () => {
                if (confirm('Are you sure you want to cancel the payment?')) {
                    this.closeIframeModal(modal);
                }
            });

            return modal;
        },

        /**
         * Handle iFrame postMessage
         *
         * @param {MessageEvent} event
         */
        handleIframeMessage: function (event) {
            // Validate origin (should be from Kashier)
            if (!event.origin.includes('kashier.io')) {
                return;
            }

            const data = event.data;

            if (data.type === 'kashier_payment_success') {
                // Payment successful
                this.handlePaymentSuccess(data);
            } else if (data.type === 'kashier_payment_failed') {
                // Payment failed
                this.handlePaymentFailed(data);
            }
        },

        /**
         * Handle payment success
         *
         * @param {Object} data
         */
        handlePaymentSuccess: function (data) {
            console.log('Kashier: Payment successful', data);

            // Close modal if open
            const modal = document.querySelector('.kashier-iframe-modal');
            if (modal) {
                this.closeIframeModal(modal);
            }

            // Redirect to thank you page
            if (data.redirect_url) {
                window.location.href = data.redirect_url;
            }
        },

        /**
         * Handle payment failed
         *
         * @param {Object} data
         */
        handlePaymentFailed: function (data) {
            console.error('Kashier: Payment failed', data);

            // Close modal if open
            const modal = document.querySelector('.kashier-iframe-modal');
            if (modal) {
                this.closeIframeModal(modal);
            }

            // Show error message
            this.showErrorMessage(data.message || 'Payment failed. Please try again.');
        },

        /**
         * Close iFrame modal
         *
         * @param {HTMLElement} modal
         */
        closeIframeModal: function (modal) {
            if (modal && modal.parentNode) {
                modal.parentNode.removeChild(modal);
            }
        },

        /**
         * Show error message
         *
         * @param {string} message
         */
        showErrorMessage: function (message) {
            const alertDiv = document.createElement('div');
            alertDiv.className = 'fluent-cart-alert fluent-cart-alert-error';
            alertDiv.innerHTML = `
                <span class="dashicons dashicons-warning"></span>
                <span>${message}</span>
            `;

            const checkoutForm = document.querySelector('.fluent-cart-checkout-form');
            if (checkoutForm) {
                checkoutForm.insertBefore(alertDiv, checkoutForm.firstChild);

                // Auto remove after 5 seconds
                setTimeout(() => {
                    alertDiv.remove();
                }, 5000);
            }
        }
    };

    // Initialize on DOM ready
    $(document).ready(function () {
        KashierCheckout.init();
    });

    // Also listen for FluentCart's custom ready event if available
    document.addEventListener('fluentCartReady', function () {
        KashierCheckout.init();
    });

})(jQuery);