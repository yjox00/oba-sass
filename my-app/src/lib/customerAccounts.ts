import crypto from "crypto";
import { Types } from "mongoose";

import Customer from "@/models/Customer";
import CustomerLoginToken from "@/models/CustomerLoginToken";
import { hashPassword } from "@/lib/utils/hashPassword";

const randomPassword = () => crypto.randomBytes(9).toString("base64url").slice(0, 12);
const randomToken = () => crypto.randomBytes(32).toString("hex");

type EnsureCustomerParams = {
  name: string;
  email: string;
  storeId: Types.ObjectId;
};

type EnsureCustomerOptions = {
  rotatePassword?: boolean;
};

type EnsureCustomerResult = {
  customer: Awaited<ReturnType<typeof Customer.findOne>> extends infer Doc ? Doc : never;
  passwordIssued?: string;
  isNew: boolean;
};

export async function ensureCustomerRecord(
  { name, email, storeId }: EnsureCustomerParams,
  options: EnsureCustomerOptions = {},
): Promise<EnsureCustomerResult> {
  const { rotatePassword = false } = options;
  let customer = await Customer.findOne({ email });
  if (!customer) {
    const plainPassword = randomPassword();
    const hashed = await hashPassword(plainPassword);
    customer = await Customer.create({
      name: name || email,
      email,
      password_hash: hashed,
      store_id: storeId,
      subscriptions: [],
      created_at: new Date(),
    });
    return { customer, passwordIssued: plainPassword, isNew: true };
  }

  let passwordIssued: string | undefined;
  let dirty = false;
  if (rotatePassword) {
    passwordIssued = randomPassword();
    customer.password_hash = await hashPassword(passwordIssued);
    dirty = true;
  }
  if (!customer.name && name) {
    customer.name = name;
    dirty = true;
  }
  if (!customer.store_id && storeId) {
    customer.store_id = storeId;
    dirty = true;
  }
  if (dirty) {
    await customer.save();
  }
  return { customer, passwordIssued, isNew: false };
}

type IssueTokenOptions = {
  ttlHours?: number;
  reuseExisting?: boolean;
};

export async function issueCustomerLoginToken(
  customer: { _id: Types.ObjectId } | Types.ObjectId | string,
  options: IssueTokenOptions = {},
) {
  const customerId =
    typeof customer === "string"
      ? new Types.ObjectId(customer)
      : customer instanceof Types.ObjectId
        ? customer
        : customer._id;

  const { ttlHours = 24, reuseExisting = true } = options;
  const now = new Date();

  if (reuseExisting) {
    const existing = await CustomerLoginToken.findOne({
      customer: customerId,
      expires_at: { $gt: now },
    })
      .sort({ expires_at: -1 })
      .lean();
    if (existing) {
      return existing.token;
    }
  }

  const token = randomToken();
  const expiresAt = new Date(now.getTime() + ttlHours * 60 * 60 * 1000);

  await CustomerLoginToken.create({
    customer: customerId,
    token,
    expires_at: expiresAt,
  });
  return token;
}
