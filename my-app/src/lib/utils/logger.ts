export const log = (...msg: unknown[]) => {
  if (process.env.NODE_ENV === "development") {
    console.log("[DEV LOG]:", ...msg);
  }
};
