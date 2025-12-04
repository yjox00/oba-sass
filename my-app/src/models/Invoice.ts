import { Schema, model, models, Types, Document } from "mongoose";

export interface IInvoice extends Document {
  _id: Types.ObjectId;
  customer: Types.ObjectId;
  customer_email: string;
  customer_name: string;
  plan_id: string;
  plan_name: string;
  plan_slug: string;
  plan_duration_months?: number;
  cycle_label?: string;
  amount: number;
  currency: string;
  connections: number; // Number of devices/subscriptions to create
  status: 'pending' | 'paid' | 'failed' | 'cancelled';
  payment_method?: 'stripe' | 'paypal';
  payment_intent_id?: string;
  payment_session_id?: string;
  verification_id?: string;
  verification_token?: string;
  whatsapp?: string;
  bouquet_id?: string;  // Selected IPTV package ID
  bouquet_name?: string; // Selected IPTV package name
  due_date: Date;
  paid_at?: Date;
  notes?: string;
  invoice_url?: string;
  welcome_email_sent_at?: Date;

  // Subscription provisioning
  subscription?: Types.ObjectId;
  provisioning_mode: 'auto' | 'manual';
  provisioning_status: 'pending' | 'completed' | 'failed';
  provisioning_error?: string;

  createdAt: Date;
  updatedAt: Date;
}

const InvoiceSchema = new Schema<IInvoice>(
  {
    customer: { type: Schema.Types.ObjectId, ref: 'Customer', required: true, index: true },
    customer_email: { type: String, required: true, lowercase: true, trim: true },
    customer_name: { type: String, required: true, trim: true },
    plan_id: { type: String, required: true, trim: true },
    plan_name: { type: String, required: true, trim: true },
    plan_slug: { type: String, required: true, trim: true },
    plan_duration_months: { type: Number, min: 1, default: null },
    cycle_label: { type: String, default: "" },
    amount: { type: Number, required: true, min: 0 },
    currency: { type: String, required: true, uppercase: true, trim: true, maxlength: 6 },
    connections: { type: Number, required: true, default: 1, min: 1 }, // Number of devices
    status: { type: String, enum: ['pending', 'paid', 'failed', 'cancelled'], default: 'pending', required: true, index: true },
    payment_method: { type: String, enum: ['stripe', 'paypal'] },
    payment_intent_id: { type: String, trim: true },
    payment_session_id: { type: String, trim: true },
    verification_id: { type: String, trim: true },
    verification_token: { type: String, trim: true },
    whatsapp: { type: String, trim: true },
    bouquet_id: { type: String, trim: true }, // IPTV package ID
    bouquet_name: { type: String, trim: true }, // IPTV package name
    due_date: { type: Date, required: true },
    paid_at: { type: Date },
    notes: { type: String, default: '' },
    invoice_url: { type: String, default: '' },
    welcome_email_sent_at: { type: Date },

    // Subscription provisioning
    subscription: { type: Schema.Types.ObjectId, ref: 'Subscription' },
    provisioning_mode: { type: String, enum: ['auto', 'manual'], default: 'auto' },
    provisioning_status: { type: String, enum: ['pending', 'completed', 'failed'], default: 'pending' },
    provisioning_error: { type: String, default: '' },
  },
  {
    timestamps: true,
  }
);

// Indexes for common queries
InvoiceSchema.index({ customer: 1, status: 1 });
InvoiceSchema.index({ customer_email: 1, status: 1 });
InvoiceSchema.index({ createdAt: -1 });

const Invoice = models.Invoice || model<IInvoice>("Invoice", InvoiceSchema);
export default Invoice;
