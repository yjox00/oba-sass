import mongoose from 'mongoose';
import { Strong8kPanel } from './src/lib/panels/strong8k.js';

// Connect to MongoDB
await mongoose.connect('mongodb://localhost:27017/sassai');

// Get panel configuration
const Panel = mongoose.model('Panel', new mongoose.Schema({}, { strict: false, collection: 'panels' }));

const panel = await Panel.findOne({ enabled: true, is_default: true }).lean();

console.log('\n🔍 Panel Configuration:\n');

if (!panel) {
  console.log('❌ NO DEFAULT PANEL FOUND!');
  console.log('\nYou need to:');
  console.log('1. Go to http://localhost:3000/admin/iptv');
  console.log('2. Add your Strong 8K panel');
  console.log('3. Set API URL and API Key');
  console.log('4. Click "Make Default"');
  console.log('5. Select a default bouquet');
  process.exit(1);
}

console.log('✅ Panel found');
console.log('Name:', panel.name || 'N/A');
console.log('API URL:', panel.api_url || '❌ NOT SET');
console.log('API Key:', panel.api_key ? '✅ SET (hidden)' : '❌ NOT SET');
console.log('Enabled:', panel.enabled ? '✅ YES' : '❌ NO');
console.log('Default:', panel.is_default ? '✅ YES' : '❌ NO');
console.log('Default Bouquet:', panel.settings?.selected_bouquet_id || '❌ NOT SET');

// Test API connection
if (panel.api_url && panel.api_key) {
  console.log('\n🧪 Testing Strong 8K API Connection...\n');
  
  try {
    const panelService = new Strong8kPanel(panel.api_url, panel.api_key);
    
    // Test 1: Get reseller info
    console.log('Test 1: Getting reseller info...');
    const resellerInfo = await panelService.getResellerInfo();
    console.log('✅ Reseller:', resellerInfo.username);
    console.log('   Credits:', resellerInfo.credits);
    console.log('   Status:', resellerInfo.status);
    
    // Test 2: Get bouquets
    console.log('\nTest 2: Getting available bouquets...');
    const bouquets = await panelService.getBouquets();
    console.log(`✅ Found ${bouquets.length} bouquets:`);
    bouquets.forEach((b, i) => {
      console.log(`   ${i + 1}. ${b.name} (ID: ${b.id})`);
    });
    
    // Test 3: Create test M3U subscription
    const testBouquetId = panel.settings?.selected_bouquet_id || bouquets[0]?.id;
    
    if (testBouquetId) {
      console.log(`\n🎯 Creating TEST M3U subscription with bouquet: ${testBouquetId}...\n`);
      
      const result = await panelService.createM3U({
        sub: 1, // 1 month
        pack: testBouquetId,
        country: 'ALL',
        notes: 'TEST - Created by diagnostic script',
      });
      
      console.log('✅ M3U Subscription Created!');
      console.log('   Status:', result.status);
      console.log('   User ID:', result.user_id);
      console.log('   M3U URL:', result.url);
      console.log('   Message:', result.message);
      
      // Parse Xtream credentials
      const creds = Strong8kPanel.parseM3UUrl(result.url);
      if (creds) {
        console.log('\n📺 Xtream Credentials:');
        console.log('   Host:', creds.host);
        console.log('   Username:', creds.username);
        console.log('   Password:', creds.password);
      }
      
      console.log('\n✅ API is working correctly!');
      console.log('\n⚠️  NOTE: A test subscription was created. You may want to disable it in your Strong 8K panel.');
      
    } else {
      console.log('\n⚠️  No bouquet ID available for testing');
    }
    
  } catch (error) {
    console.error('\n❌ API Error:', error.message);
    console.log('\nPossible issues:');
    console.log('1. Invalid API key');
    console.log('2. API URL incorrect');
    console.log('3. Network/firewall blocking request');
    console.log('4. Strong 8K service down');
  }
} else {
  console.log('\n⚠️  Cannot test API - missing API URL or API Key');
}

await mongoose.disconnect();
console.log('\n✅ Done!\n');
process.exit(0);
