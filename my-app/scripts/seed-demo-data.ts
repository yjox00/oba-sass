/**
 * Seed demo analytics data (development only).
 *
 * Run with:
 *   cd my-app
 *   npx ts-node --project tsconfig.json scripts/seed-demo-data.ts
 *
 * The script creates demo stores, customers, invoices, subscriptions, and trial requests
 * so the analytics dashboard has realistic information. It only targets records tagged
 * with the DEMO_TAG constant and uses deterministic emails/IDs, so it can be re-run safely
 * in a development database.
 */
import "dotenv/config";
import { connectDB } from "../src/lib/mongodb";
import Store from "../src/models/Store";
import Customer from "../src/models/Customer";
import Invoice from "../src/models/Invoice";
import Subscription from "../src/models/Subscription";
import TrialRequest from "../src/models/TrialRequest";

const DEMO_TAG = "demo-data";

const plans = [
  { name: "Starter Monthly", slug: "starter-monthly", package: "starter", price: 1199 },
  { name: "Family HD", slug: "family-hd", package: "family", price: 1599 },
  { name: "Sports Ultra", slug: "sports-ultra", package: "sports", price: 1999 },
];

const paymentMethods: Array<"stripe" | "paypal"> = ["stripe", "paypal"];

async function seed() {
  if (process.env.NODE_ENV === "production") {
    throw new Error("Demo seeding is only allowed in non-production environments.");
  }

  await connectDB();
  console.log("Connected to MongoDB, purging previous demo data...");

  await Promise.all([
    Invoice.deleteMany({ notes: DEMO_TAG }),
    Subscription.deleteMany({ manual_notes: DEMO_TAG }),
    TrialRequest.deleteMany({ notes: DEMO_TAG }),
    Customer.deleteMany({ email: /demo-user-\d+@example\.com/ }),
  ]);

  const store = await Store.findOneAndUpdate(
    { store_id: "demo-store" },
    {
      store_name: "Demo IPTV Store",
      domain: "demo-iptv.local",
      api_key: "demo-key",
      language: "english",
      active: true,
      notification_email: "demo@iptv.local",
      payment: {
        stripe: { enabled: true, publishable_key: "pk_demo", secret_key: "sk_demo", webhook_secret: "whsec_demo" },
        paypal: { enabled: true, client_id: "paypal_demo", client_secret: "paypal_secret" },
      },
      smtp: {
        host: "smtp.demo.local",
        port: 587,
        secure: false,
        username: "demo",
        password: "demo",
      },
    },
    { upsert: true, new: true },
  );

  const customers = [];
  for (let i = 1; i <= 5; i += 1) {
    const customer = await Customer.create({
      name: `Demo Customer ${i}`,
      email: `demo-user-${i}@example.com`,
      password_hash: "$2b$10$k9hZLQ9u4aF6MqFmoV0meL0xuxMxDPZWS9Vyhi3F7S3w7Dnk3a5a", // dummy hash
      store_id: store._id,
      subscriptions: [],
    });
    customers.push(customer);
  }

  const start = new Date();
  start.setHours(0, 0, 0, 0);
  start.setDate(start.getDate() - 29);

  console.log("Creating demo invoices & subscriptions...");
  for (let day = 0; day < 30; day += 1) {
    const dayDate = new Date(start);
    dayDate.setDate(start.getDate() + day);
    const plan = plans[day % plans.length];
    const amount = plan.price + Math.round(Math.random() * 500);
    const paymentMethod = paymentMethods[day % paymentMethods.length];
    const customer = customers[day % customers.length];
    const paidAt = new Date(dayDate.getTime() + 60 * 60 * 1000);

    const invoice = await Invoice.create({
      customer: customer._id,
      customer_email: customer.email,
      customer_name: customer.name,
      plan_id: plan.slug,
      plan_name: plan.name,
      plan_slug: plan.slug,
      amount,
      currency: "USD",
      connections: 1,
      status: "paid",
      payment_method: paymentMethod,
      due_date: dayDate,
      paid_at: paidAt,
      notes: DEMO_TAG,
      provisioning_status: "completed",
      provisioning_mode: "auto",
      createdAt: dayDate,
      updatedAt: paidAt,
    });

    const subscription = await Subscription.create({
      customer: customer._id,
      store: store._id,
      invoice: invoice._id,
      type: "m3u",
      status: "active",
      plan_name: plan.name,
      plan_slug: plan.slug,
      plan_cycle: "monthly",
      package_id: plan.package,
      package_name: plan.name,
      device_number: 1,
      activated_at: paidAt,
      expires_at: new Date(paidAt.getTime() + 30 * 86_400_000),
      is_manual: false,
      manual_notes: DEMO_TAG,
    });

    await Customer.updateOne(
      { _id: customer._id },
      { $addToSet: { subscriptions: subscription._id } },
    );
  }

  console.log("Creating demo trial requests...");
  const trialStatuses: Array<"pending" | "assigned" | "archived"> = ["pending", "assigned", "pending", "archived"];
  for (let i = 0; i < 6; i += 1) {
    await TrialRequest.create({
      store: store._id,
      store_id: store.store_id,
      store_domain: store.domain,
      name: `Trial Prospect ${i + 1}`,
      email: `prospect${i + 1}@example.com`,
      plan_requested: plans[i % plans.length].name,
      notes: DEMO_TAG,
      status: trialStatuses[i % trialStatuses.length],
      createdAt: new Date(Date.now() - i * 86_400_000),
      updatedAt: new Date(Date.now() - i * 86_400_000),
    });
  }

  console.log("Demo data seeded successfully.");
  process.exit(0);
}

seed().catch((error) => {
  console.error(error);
  process.exit(1);
});
