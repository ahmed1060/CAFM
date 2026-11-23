import { useMutation } from "@tanstack/react-query";
import { authApi } from "../api/auth.api";

export const useSendOtp = () => {
  return useMutation({
    mutationFn: () => authApi.post("/2fa/send"),
  });
};

export const useVerifyOtp = () => {
  return useMutation({
    mutationFn: ({ code }: { code: string }) =>
      authApi.post("/2fa/verify", { code }),
  });
};
