import jwt from "jsonwebtoken";

const JWT_SECRET = process.env.JWT_SECRET || process.env.NEXTAUTH_SECRET;

export function createJwt(payload: object, expiresIn: string | number = "7d"): string {
  if (!JWT_SECRET) {
    throw new Error("Missing JWT secret. Set JWT_SECRET or NEXTAUTH_SECRET in your environment.");
  }

  const options: jwt.SignOptions = { expiresIn: expiresIn as jwt.SignOptions["expiresIn"] };
  return jwt.sign(payload, JWT_SECRET as jwt.Secret, options);
}
