import('node:fs').then(async (fs) => {
  const mongoose = await import('mongoose');
  
  // Connect to MongoDB
  await mongoose.default.connect('mongodb://localhost:27017/sassai');
  
  console.log('\n=== CHECKING BOUQUETS & PRICING ===\n');
  
  // Check panels
  const Panel = mongoose.default.model('Panel', new mongoose.default.Schema({}, { strict: false, collection: 'panels' }));
  const panels = await Panel.find().lean();
  
  console.log('📦 Panels:', panels.length);
  panels.forEach(p => {
    console.log(`  - ${p.name}: enabled=${p.enabled}, default=${p.is_default}, type=${p.type}`);
    if (p.settings) {
      console.log(`    Bouquet ID: ${p.settings.selected_bouquet_id || 'NOT SET'}`);
    }
  });
  
  // Check pricing plans
  const PricingPlan = mongoose.default.model('PricingPlan', new mongoose.default.Schema({}, { strict: false, collection: 'pricing_plans' }));
  const plans = await Panel.find().lean();
  
  console.log('\n💰 Pricing Plans:');
  const pricingPlans = await PricingPlan.find().lean();
  pricingPlans.forEach(p => {
    console.log(`  - ${p.tier} (${p.cycle}): $${p.price} ${p.currency}, ${p.duration_months}mo, ${p.connections} devices`);
  });
  
  // Test bouquets API
  console.log('\n🔌 Testing Bouquets API...');
  try {
    const response = await fetch('http://localhost:3000/api/bouquets');
    const data = await response.json();
    console.log('  Status:', response.status);
    console.log('  Bouquets:', JSON.stringify(data, null, 2));
  } catch (error) {
    console.error('  Error:', error.message);
  }
  
  // Test pricing API
  console.log('\n💵 Testing Pricing API...');
  try {
    const response = await fetch('http://localhost:3000/api/pricing');
    const data = await response.json();
    console.log('  Status:', response.status);
    console.log('  Pricing:', JSON.stringify(data, null, 2));
  } catch (error) {
    console.error('  Error:', error.message);
  }
  
  await mongoose.default.disconnect();
  process.exit(0);
});
