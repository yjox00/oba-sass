import mongoose from 'mongoose';

// Connect to MongoDB
await mongoose.connect('mongodb://localhost:27017/sassai');

const AppSettings = mongoose.model('AppSettings', new mongoose.Schema({}, { strict: false, collection: 'appsettings' }));

console.log('\n🔧 Setting Auto-Provisioning Mode...\n');

// Check if settings exist
let settings = await AppSettings.findOne().lean();

if (!settings) {
  console.log('Creating new app settings document...');
  settings = await AppSettings.create({
    provisioning: {
      mode: 'auto'
    }
  });
  console.log('✅ Created with auto-provisioning enabled');
} else {
  console.log('Updating existing settings...');
  await AppSettings.updateOne(
    {},
    { 
      $set: { 
        'provisioning.mode': 'auto' 
      } 
    },
    { upsert: true }
  );
  console.log('✅ Updated to auto-provisioning mode');
}

// Verify
const updated = await AppSettings.findOne().lean();
console.log('\n📊 Current Settings:');
console.log('   Provisioning Mode:', updated?.provisioning?.mode || 'NOT SET (will default to auto)');

await mongoose.disconnect();
console.log('\n✅ Done! Auto-provisioning is now enabled.\n');
process.exit(0);
