import { z } from "zod";

export enum TrialSignupField {
  Email = "email",
}

export type TrialSignupData = {
  [TrialSignupField.Email]: string;
};

export type TrialSignupErrors = {
  [TrialSignupField.Email]?: string[];
};

export type TrialSignupState = {
  data?: TrialSignupData | null;
  errors?: TrialSignupErrors | null;
  message?: string | null;
};

export const TrialSignupSchema = z.object({
  [TrialSignupField.Email]: z
    .string()
    .email({ message: "Please enter a valid email address." })
    .min(5, { message: "Email address must be longer than 5 characters." })
    .max(255, { message: "Email address must be less than 255 characters." })
    .refine((email) => !/\.ru$/.test(email), {
      message: "No russian domains allowed.",
    })
    .refine((email) => !/\.by$/.test(email), {
      message: "No belarusian domains allowed.",
    }),
});
