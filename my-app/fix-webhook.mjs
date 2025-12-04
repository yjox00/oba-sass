// Quick Fix Script for Webhook Issues
// This will help diagnose and fix the webhook configuration

const devPort = process.env.NEXT_DEV_PORT || 3000;

console.log('\ndY"? Webhook Configuration Check\n');

console.log('dY"< Steps to Fix:\n');

console.log('1. Update .env.local with the webhook secret from Stripe CLI:');
console.log('   STRIPE_WEBHOOK_SECRET=whsec_40047dcb6d5fd53fefd143c6d9fb75c9878c6746d37926d230eeba2a435d148f');
console.log('');

console.log('2. Restart Next.js server (Ctrl+C then npm run dev)');
console.log('');

console.log('3. Keep Stripe CLI running in separate terminal:');
console.log(`   stripe listen --forward-to localhost:${devPort}/api/webhooks/stripe`);
console.log('');

console.log('4. Complete a NEW test purchase');
console.log('');

console.log('5. Watch for these messages:');
console.log('   �o. Stripe CLI: --> payment_intent.succeeded');
console.log('   �o. Next.js: [Webhook] Auto-provisioning subscription');
console.log('   �o. Next.js: [autoProvisionSubscription] Device 1 created');
console.log('');

console.log('�?O Current Issue:');
console.log('   - Webhook secret in .env.local doesn\'t match Stripe CLI');
console.log('   - Webhooks are being rejected (not showing in Stripe CLI)');
console.log('   - Invoice stays "pending" because webhook never fires');
console.log('');

console.log('dYZ_ The Fix:');
console.log('   Copy the webhook secret from Stripe CLI output and paste it in .env.local');
console.log('   Then restart the server!');
console.log('');
