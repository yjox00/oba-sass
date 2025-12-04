import mongoose from 'mongoose';

await mongoose.connect('mongodb://localhost:27017/sassai');

const PricingPlan = mongoose.model('PricingPlan', new mongoose.Schema({}, { strict: false, collection: 'pricing_plans' }));

console.log('\n📊 Current Pricing Plans:\n');
const plans = await PricingPlan.find().lean();
plans.forEach(p => {
  console.log(`  ${p.tier} (${p.cycle}): $${p.price} ${p.currency} - ${p.duration_months}mo, ${p.connections} devices`);
});

console.log('\n💰 Updating Starter Monthly to $14.99...\n');

await PricingPlan.updateOne(
  { tier: 'Starter', cycle: 'monthly' },
  { 
    $set: { 
      price: 14.99,
      duration_months: 1,
      connections: 1
    } 
  }
);

console.log('✅ Updated!\n');

console.log('📊 New Pricing Plans:\n');
const updatedPlans = await PricingPlan.find().lean();
updatedPlans.forEach(p => {
  console.log(`  ${p.tier} (${p.cycle}): $${p.price} ${p.currency} - ${p.duration_months}mo, ${p.connections} devices`);
});

await mongoose.disconnect();
console.log('\n✅ Done!');
process.exit(0);
