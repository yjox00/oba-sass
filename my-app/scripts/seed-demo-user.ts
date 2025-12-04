import "dotenv/config";
import mongoose from "mongoose";

import { connectDB } from "@/lib/mongodb";
import Store from "@/models/Store";
import Customer from "@/models/Customer";
import IPTVAccount from "@/models/IPTVAccount";
import Subscription from "@/models/Subscription";
import Invoice from "@/models/Invoice";
import Trial from "@/models/Trial";
import { hashPassword } from "@/lib/utils/hashPassword";

const DEMO_EMAIL = process.env.SEED_CUSTOMER_EMAIL || "demo@sassai.tv";
const DEMO_PASSWORD = process.env.SEED_CUSTOMER_PASSWORD || "demo1234";

const delayDays = (days: number) => new Date(Date.now() + days * 24 * 60 * 60 * 1000);

async function seedUser() {
  await connectDB();
  const store = await Store.findOne();
  if (!store) {
    throw new Error("No store available. Connect a store before seeding demo users.");
  }

  let customer = await Customer.findOne({ email: DEMO_EMAIL });
  if (!customer) {
    customer = await Customer.create({
      name: "Demo Customer",
      email: DEMO_EMAIL,
      password_hash: await hashPassword(DEMO_PASSWORD),
      store_id: store._id,
      subscriptions: [],
      created_at: new Date(),
    });
    console.log(`Created demo customer ${DEMO_EMAIL}`);
  } else {
    console.log(`Demo customer already exists (${DEMO_EMAIL})`);
  }

  let iptvAccount = await IPTVAccount.findOne({ username: "demo-user" });
  if (!iptvAccount) {
    iptvAccount = await IPTVAccount.create({
      username: "demo-user",
      password: "demo-pass-123",
      portal_url: "https://portal.sassai.tv",
      m3u_url: "https://portal.sassai.tv/m3u/demo-user",
      expires_at: delayDays(30),
      active: true,
      created_at: new Date(),
    });
    console.log("Created IPTV account demo-user");
  }

  const subscription = await Subscription.findOneAndUpdate(
    { customer_id: customer._id },
    {
      customer_id: customer._id,
      store_id: store._id,
      plan: "Starter IPTV - Monthly",
      status: "active",
      expires_at: delayDays(28),
      iptv_account_id: iptvAccount._id,
      created_at: new Date(),
    },
    { upsert: true, new: true, setDefaultsOnInsert: true },
  );

  await Invoice.findOneAndUpdate(
    { subscription_id: subscription._id },
    {
      customer_id: customer._id,
      subscription_id: subscription._id,
      amount: 24.99,
      currency: "USD",
      invoice_url: "https://billing.sassai.tv/invoices/INV-DEMO",
      created_at: new Date(),
    },
    { upsert: true, new: true, setDefaultsOnInsert: true },
  );

  const trialId = `TRL-${Math.random().toString(36).slice(2, 8).toUpperCase()}`;
  await Trial.findOneAndUpdate(
    { assigned_to: DEMO_EMAIL },
    {
      trial_id: trialId,
      link: "http://line.demo-iptv.net/get.php?username=demo-user&password=demo-pass&type=m3u",
      host: "line.demo-iptv.net",
      duration_hours: 24,
      status: "active",
      username: "demo-user",
      password: "demo-pass",
      contact: `${customer.name} <${customer.email}>`,
      whatsapp: "+11234567890",
      assigned_to: DEMO_EMAIL,
      expires_at: delayDays(1),
      activated_at: new Date(),
    },
    { upsert: true, new: true, setDefaultsOnInsert: true },
  );

  console.log("Demo user data seeded successfully.");
}

seedUser()
  .catch((error) => {
    console.error(error);
    process.exitCode = 1;
  })
  .finally(async () => {
    await mongoose.disconnect();
  });
