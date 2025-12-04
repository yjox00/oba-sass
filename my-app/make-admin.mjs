import { connectDB } from "./src/lib/mongodb";
import Customer from "./src/models/Customer";

/**
 * Script to make a customer an admin
 * Usage: node make-admin.mjs your-email@example.com
 */

const email = process.argv[2];

if (!email) {
  console.error("❌ Please provide an email address");
  console.log("Usage: node make-admin.mjs your-email@example.com");
  process.exit(1);
}

async function makeAdmin() {
  try {
    await connectDB();
    
    const customer = await Customer.findOne({ email: email.toLowerCase() });
    
    if (!customer) {
      console.error(`❌ Customer not found with email: ${email}`);
      process.exit(1);
    }
    
    customer.role = 'admin';
    await customer.save();
    
    console.log(`✅ Successfully made ${email} an admin!`);
    console.log(`Customer ID: ${customer._id}`);
    console.log(`Name: ${customer.name}`);
    
    process.exit(0);
  } catch (error) {
    console.error("❌ Error:", error);
    process.exit(1);
  }
}

makeAdmin();
