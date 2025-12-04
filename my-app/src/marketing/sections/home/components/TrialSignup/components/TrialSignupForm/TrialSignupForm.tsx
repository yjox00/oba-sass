'use client';

import {
  ChangeEvent,
  useActionState,
  useEffect,
  useMemo,
  useRef,
  useState,
} from 'react';
import { toast } from 'react-toastify';
import clsx from 'clsx';
import { startTrialAction } from '@/marketing/lib/actions/trialSignupAction';
import {
  TrialSignupData,
  TrialSignupField,
  TrialSignupState,
} from '@/marketing/lib/actions/trialSignup.types';
import SuccessIcon from '@/marketing/sections/home/components/TrialSignup/components/TrialSignupForm/images/success.svg';
import { Button, ButtonColor, UIComponentSize } from '@/marketing/ui';
import styles from './TrialSignupForm.module.scss';

const initialState: TrialSignupState = {
  data: {
    [TrialSignupField.Email]: '',
  },
  message: null,
  errors: null,
};

export const TrialSignupForm = () => {
  const [formValues, setFormValues] = useState<TrialSignupState['data']>(initialState.data);
  const [state, formAction] = useActionState(startTrialAction, initialState);
  const emailInputRef = useRef<HTMLInputElement>(null);

  const handleSuccessFormSend = (data: TrialSignupState['data']) => {
    setFormValues(initialState.data);
    emailInputRef.current?.blur();
    const email = data?.[TrialSignupField.Email];
    const successMessage = email
      ? `Thanks, ${email}! We'll reach out with onboarding details soon.`
      : "Thanks! We'll reach out with onboarding details soon.";

    toast.success(successMessage, {
      icon: <SuccessIcon width="20px" height="20px" />,
      theme: 'dark',
      autoClose: 5000,
    });
  };

  useEffect(() => {
    if (!state.errors && state.message) {
      const timeout = window.setTimeout(() => handleSuccessFormSend(state.data), 0);
      return () => window.clearTimeout(timeout);
    }
  }, [state]);

  const handleFormFieldsChange = <Value extends string>(key: TrialSignupField, value: Value) => {
    setFormValues({
      ...formValues,
      [key]: value,
    });
  };

  const handleEmailFieldChange = (e: ChangeEvent<HTMLInputElement>) => {
    handleFormFieldsChange<TrialSignupData[TrialSignupField.Email]>(
      TrialSignupField.Email,
      e.target.value,
    );
  };

  const errorsList: string[] = useMemo(() => {
    if (!state.errors) {
      return [];
    }

    return Object.entries(state.errors)
      .map(([, value]) => value)
      .flat()
      .filter(Boolean) as string[];
  }, [state.errors]);

  return (
    <form className={styles.root} action={formAction}>
      <input
        ref={emailInputRef}
        className={clsx(styles.input, { [styles.error]: errorsList?.length })}
        name={TrialSignupField.Email}
        value={formValues?.email}
        onChange={handleEmailFieldChange}
        placeholder="Work email"
        autoComplete="email"
      />

      {errorsList?.length > 0 && (
        <div className={styles.errorsWrapper}>
          {errorsList.map((err, index) => (
            <p key={index} className={styles.errorMessage}>
              {err}
            </p>
          ))}
        </div>
      )}

      <Button
        className={styles.cta}
        color={ButtonColor.White}
        size={UIComponentSize.Large}
        type="submit"
      >
        Request access
      </Button>
    </form>
  );
};

export default TrialSignupForm;
