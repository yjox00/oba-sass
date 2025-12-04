/**
 * Quick script to make a customer an admin
 * Run this in MongoDB Compass or mongosh
 */

// Find your customer by email and update their role to 'admin'
db.customers.updateOne(
  { email: "your-email@example.com" },  // Replace with your actual email
  { $set: { role: "admin" } }
);

// Verify the update
db.customers.findOne({ email: "your-email@example.com" });
