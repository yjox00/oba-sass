'use client';

import { useState, type ChangeEvent, type FormEvent } from "react";
import { toast } from "react-toastify";
import styles from "./contact.module.scss";
import { Button } from "@/marketing/ui";

type FormValues = {
  name: string;
  email: string;
  message: string;
};

const initialValues: FormValues = {
  name: "",
  email: "",
  message: "",
};

const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export default function ContactPage() {
  const [values, setValues] = useState<FormValues>(initialValues);
  const [errors, setErrors] = useState<Partial<FormValues>>({});
  const [isSubmitting, setIsSubmitting] = useState(false);

  const validate = (payload: FormValues) => {
    const nextErrors: Partial<FormValues> = {};
    if (!payload.name.trim()) {
      nextErrors.name = "Please add your name.";
    }
    if (!emailPattern.test(payload.email.trim())) {
      nextErrors.email = "Enter a valid work email.";
    }
    if (payload.message.trim().length < 10) {
      nextErrors.message = "Tell us a bit more so we can direct you to the right team.";
    }
    return nextErrors;
  };

  const handleChange =
    (field: keyof FormValues) => (event: ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    setValues((prev) => ({ ...prev, [field]: event.target.value }));
    if (errors[field]) {
      setErrors((prev) => ({ ...prev, [field]: undefined }));
    }
  };

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const nextErrors = validate(values);
    setErrors(nextErrors);

    if (Object.keys(nextErrors).length > 0) {
      return;
    }

    setIsSubmitting(true);
    // simulate API call
    setTimeout(() => {
      toast.success("Thanks! We’ll be in touch shortly.");
      setValues(initialValues);
      setIsSubmitting(false);
    }, 600);
  };

  return (
    <div className={styles.root}>
      <div className={styles.card}>
        <h1 className={styles.title}>Talk to the Obalytics team</h1>
        <p className={styles.description}>
          Have questions about pricing, onboarding, or enterprise features? Drop us a note and one of our product
          specialists will get back to you quickly.
        </p>

        <form className={styles.form} onSubmit={handleSubmit} noValidate>
          <div className={styles.field}>
            <input
              className={`${styles.input} ${errors.name ? styles.inputError : ""}`}
              type="text"
              placeholder="Full name"
              autoComplete="name"
              value={values.name}
              onChange={handleChange("name")}
              aria-invalid={Boolean(errors.name)}
            />
            {errors.name ? <p className={styles.errorMessage}>{errors.name}</p> : null}
          </div>
          <div className={styles.field}>
            <input
              className={`${styles.input} ${errors.email ? styles.inputError : ""}`}
              type="email"
              placeholder="Work email"
              autoComplete="email"
              value={values.email}
              onChange={handleChange("email")}
              aria-invalid={Boolean(errors.email)}
            />
            {errors.email ? <p className={styles.errorMessage}>{errors.email}</p> : null}
          </div>
          <div className={styles.field}>
            <textarea
              className={`${styles.textarea} ${errors.message ? styles.inputError : ""}`}
              placeholder="How can we help?"
              value={values.message}
              onChange={handleChange("message")}
              aria-invalid={Boolean(errors.message)}
            />
            {errors.message ? <p className={styles.errorMessage}>{errors.message}</p> : null}
          </div>
          <Button type="submit" className={styles.cta} disabled={isSubmitting}>
            {isSubmitting ? "Sending..." : "Send message"}
          </Button>
        </form>
      </div>
    </div>
  );
}
