import nodemailer from "nodemailer";
import type { HydratedDocument } from "mongoose";
import type { IStore } from "@/models/Store";

export type StoreDoc = HydratedDocument<IStore> | (IStore & { _id?: unknown }) | null;

const env = {
  host: process.env.SMTP_HOST || process.env.SASSAI_SMTP_HOST || "",
  port: process.env.SMTP_PORT || process.env.SASSAI_SMTP_PORT || "",
  secure: process.env.SMTP_SECURE || process.env.SASSAI_SMTP_SECURE || "",
  username: process.env.SMTP_USERNAME || process.env.SMTP_USER || "",
  password: process.env.SMTP_PASSWORD || process.env.SMTP_PASS || "",
  from: process.env.SMTP_FROM || process.env.SASSAI_SMTP_FROM || "",
  fromName: process.env.SMTP_FROM_NAME || process.env.SASSAI_SMTP_FROM_NAME || "",
};

const parsePort = (value?: string) => {
  if (!value) return undefined;
  const parsed = Number(value);
  return Number.isFinite(parsed) ? parsed : undefined;
};

const parseSecure = (value?: string) => {
  if (!value) return undefined;
  const normalized = value.toLowerCase();
  return normalized === "true" || normalized === "1";
};

export type MailTransportConfig = {
  transporter: nodemailer.Transporter;
  fromAddress: string;
  storeName: string;
};

export function buildMailTransport(store: StoreDoc): MailTransportConfig | null {
  const host = store?.smtp?.host || env.host;
  if (!host) {
    return null;
  }

  const port = store?.smtp?.port ?? parsePort(env.port) ?? 587;
  const secure =
    typeof store?.smtp?.secure === "boolean"
      ? store.smtp.secure
      : parseSecure(env.secure) ?? false;

  const username = store?.smtp?.username || env.username;
  const password = store?.smtp?.password || env.password;

  const transportOptions: nodemailer.TransportOptions = {
    host,
    port,
    secure,
  };

  if (username && password) {
    transportOptions.auth = { user: username, pass: password };
  }

  const transporter = nodemailer.createTransport(transportOptions);
  const storeName =
    store?.store_name ||
    env.fromName ||
    store?.domain ||
    "IP-TV Store";
  const fromAddress = store?.smtp?.username || env.from || username || "no-reply@sassai.app";

  return { transporter, fromAddress, storeName };
}
