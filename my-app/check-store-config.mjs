import mongoose from 'mongoose';

await mongoose.connect('mongodb://localhost:27017/sassai');

const Store = mongoose.model('Store', new mongoose.Schema({}, { strict: false, collection: 'stores' }));

const store = await Store.findOne({}).lean();

console.log('\n📊 Store Configuration:\n');
if (!store) {
  console.log('❌ NO STORE FOUND IN DATABASE!');
  console.log('\nYou need to:');
  console.log('1. Go to WordPress admin');
  console.log('2. Activate the SassAI IPTV Connector plugin');
  console.log('3. It will create a store record automatically');
} else {
  console.log('✅ Store found');
  console.log('Domain:', store.domain || 'NOT SET');
  console.log('Store ID:', store.store_id || 'NOT SET');
  console.log('\n📧 SMTP Configuration:');
  console.log('  Host:', store.smtp?.host || '❌ NOT SET');
  console.log('  Port:', store.smtp?.port || 587);
  console.log('  Username:', store.smtp?.username || '❌ NOT SET');
  console.log('  Password:', store.smtp?.password ? '✅ SET (hidden)' : '❌ NOT SET');
  console.log('  Notification Email:', store.notification_email || '❌ NOT SET');
  
  console.log('\n📱 Telegram Configuration:');
  console.log('  Enabled:', store.telegram?.enabled ? '✅ YES' : '❌ NO');
  console.log('  Bot Token:', store.telegram?.bot_token ? '✅ SET (hidden)' : '❌ NOT SET');
  console.log('  Chat IDs:', store.telegram?.chat_ids?.length || 0);
  
  console.log('\n💳 Payment Configuration:');
  console.log('  Stripe Enabled:', store.payment?.stripe?.enabled ? '✅ YES' : '❌ NO');
  console.log('  Stripe Key:', store.payment?.stripe?.secret_key ? '✅ SET' : '❌ NOT SET');
  
  console.log('\n📝 Summary:');
  const hasSmtp = store.smtp?.host && store.smtp?.username && store.smtp?.password;
  const hasTelegram = store.telegram?.enabled && store.telegram?.bot_token;
  
  if (!hasSmtp) {
    console.log('⚠️  SMTP NOT CONFIGURED - Emails will NOT be sent!');
    console.log('   Fix: Go to http://localhost:3000/admin/stores and configure SMTP');
  } else {
    console.log('✅ SMTP configured - Emails should work');
  }
  
  if (!hasTelegram) {
    console.log('ℹ️  Telegram not configured (optional)');
  } else {
    console.log('✅ Telegram configured');
  }
}

await mongoose.disconnect();
console.log('\n✅ Done!\n');
process.exit(0);
