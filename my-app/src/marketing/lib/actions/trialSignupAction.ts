'use server';

import {
  TrialSignupField,
  TrialSignupState,
  TrialSignupSchema,
} from "./trialSignup.types";

export async function startTrialAction(
  prevState: TrialSignupState,
  formData: FormData
): Promise<TrialSignupState> {
  'use server';

  const validatedFields = TrialSignupSchema.safeParse({
    email: formData.get(TrialSignupField.Email),
  });

  let result: TrialSignupState;

  if (!validatedFields.success) {
    result = {
      errors: validatedFields.error.flatten().fieldErrors,
      message: 'We could not start your trial yet.',
    };

    return result;
  }

  result = {
    data: validatedFields.data,
    message: 'Thanks! We will contact you shortly.',
  };

  console.log('Creating trial workspace for:', validatedFields.data.email);

  return result;
}
