import { Schema, model, models } from "mongoose";

export interface IIPTVAccount {
  username: string;
  password: string;
  portal_url: string;
  m3u_url: string;
  expires_at: Date;
  active: boolean;
  created_at: Date;
}

const IPTVAccountSchema = new Schema<IIPTVAccount>(
  {
    username: { type: String, required: true, unique: true },
    password: { type: String, required: true },
    portal_url: { type: String, required: true },
    m3u_url: { type: String, required: true },
    expires_at: { type: Date, required: true },
    active: { type: Boolean, default: true },
    created_at: { type: Date, default: Date.now },
  },
  { timestamps: true }
);

const IPTVAccount = models.IPTVAccount || model<IIPTVAccount>("IPTVAccount", IPTVAccountSchema);
export default IPTVAccount;
