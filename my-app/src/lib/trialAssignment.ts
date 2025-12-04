import mongoose from "mongoose";
import Trial, { TrialDocument } from "@/models/Trial";
import TrialRequest, { ITrialRequest } from "@/models/TrialRequest";
import { notifyTrialAssignment } from "@/lib/notifications";

export const DEFAULT_TRIAL_CONTACT = "unassigned@sassai.tv";

const objectIdRegex = /^[0-9a-fA-F]{24}$/;

async function resolveTrialById(trialId?: string | null) {
  if (!trialId) return null;
  if (objectIdRegex.test(trialId)) {
    const doc = await Trial.findById(trialId);
    if (doc) return doc;
  }
  return Trial.findOne({ trial_id: trialId });
}

export async function findAvailableTrial(trialId?: string | null) {
  if (trialId) {
    const trial = await resolveTrialById(trialId);
    if (trial && trial.status === "available") {
      return trial;
    }
    return null;
  }
  return Trial.findOne({ status: "available" }).sort({ createdAt: 1 });
}

const formatContact = (name: string, email: string) => {
  if (name?.trim()) {
    return `${name.trim()} <${email}>`;
  }
  return email;
};

export async function assignTrialDocumentToRequest(
  trial: TrialDocument,
  requestDoc: mongoose.Document<ITrialRequest> & ITrialRequest,
) {
  if (trial.status !== "available") {
    return null;
  }

  const now = new Date();
  const expiresAt = new Date(now.getTime() + trial.duration_hours * 60 * 60 * 1000);

  trial.status = "active";
  trial.activated_at = now;
  trial.expires_at = expiresAt;
  trial.assigned_to = requestDoc.email;
  trial.contact = formatContact(requestDoc.name, requestDoc.email);
  trial.whatsapp = requestDoc.whatsapp || trial.whatsapp;

  requestDoc.status = "assigned";
  requestDoc.assigned_trial_id = trial._id.toString();

  await Promise.all([trial.save(), requestDoc.save()]);
  await notifyTrialAssignment(trial, requestDoc);
  return { trial, request: requestDoc };
}

export async function assignTrialById(
  requestDoc: mongoose.Document<ITrialRequest> & ITrialRequest,
  trialId?: string | null,
) {
  const trial = await findAvailableTrial(trialId);
  if (!trial) return null;
  return assignTrialDocumentToRequest(trial, requestDoc);
}

export async function autoAssignTrialForRequest(requestDoc: mongoose.Document<ITrialRequest> & ITrialRequest) {
  return assignTrialById(requestDoc);
}
