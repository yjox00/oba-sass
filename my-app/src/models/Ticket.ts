import { Schema, model, models, Types } from "mongoose";

export interface ITicketMessage {
  message: string;
  sender: "user" | "admin";
  timestamp: Date;
}

export interface ITicket {
  customer_id: Types.ObjectId;
  messages: ITicketMessage[];
  created_at: Date;
}

const TicketMessageSchema = new Schema<ITicketMessage>(
  {
    message: { type: String, required: true },
    sender: { type: String, enum: ["user", "admin"], required: true },
    timestamp: { type: Date, default: Date.now },
  },
  { _id: false }
);

const TicketSchema = new Schema<ITicket>(
  {
    customer_id: { type: Schema.Types.ObjectId, ref: "Customer", required: true },
    messages: { type: [TicketMessageSchema], default: [] },
    created_at: { type: Date, default: Date.now },
  },
  { timestamps: true }
);

const Ticket = models.Ticket || model<ITicket>("Ticket", TicketSchema);
export default Ticket;
