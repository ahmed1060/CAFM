import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { Box, Button, HStack, Input, Stack, Text } from "@chakra-ui/react";
import { useState, useRef, useEffect } from "react";
import BaseField from "@/core/components/ui/form/BaseField";
import { useSendOtp, useVerifyOtp } from "../hooks/otp";
import { useQueryClient } from "@tanstack/react-query";
import { useNavigate } from "react-router";

const OTP_LENGTH = 6;
const RESEND_COOLDOWN = 60;

const OTPForm = () => {
  const queryClient = useQueryClient();
  const { isLoading: isAuthLoading } = useAuth();

  const [otpValues, setOtpValues] = useState<string[]>(
    new Array(OTP_LENGTH).fill(""),
  );
  const inputRefs = useRef<Array<HTMLInputElement | null>>(
    new Array(OTP_LENGTH).fill(null),
  );

  const [cooldown, setCooldown] = useState(0);
  const timerRef = useRef<ReturnType<typeof setInterval> | null>(null);

  const startCooldown = () => {
    setCooldown(RESEND_COOLDOWN);
  };

  useEffect(() => {
    if (cooldown <= 0) {
      if (timerRef.current) clearInterval(timerRef.current);
      return;
    }
    timerRef.current = setInterval(() => {
      setCooldown((prev) => {
        if (prev <= 1) {
          clearInterval(timerRef.current!);
          return 0;
        }
        return prev - 1;
      });
    }, 1000);

    return () => {
      if (timerRef.current) clearInterval(timerRef.current);
    };
  }, [cooldown]);

  const handleChange = (index: number, value: string) => {
    if (isNaN(Number(value))) return;

    const newOtp = [...otpValues];
    newOtp[index] = value.substring(value.length - 1);
    setOtpValues(newOtp);

    if (value && index < OTP_LENGTH - 1) {
      inputRefs.current[index + 1]?.focus();
    }
  };

  const handleKeyDown = (
    index: number,
    e: React.KeyboardEvent<HTMLInputElement>,
  ) => {
    if (e.key === "Backspace") {
      if (otpValues[index]) {
        const newOtp = [...otpValues];
        newOtp[index] = "";
        setOtpValues(newOtp);
      } else if (index > 0) {
        inputRefs.current[index - 1]?.focus();
      }
    }
  };

  const handlePaste = (e: React.ClipboardEvent<HTMLInputElement>) => {
    e.preventDefault();
    const pasted = e.clipboardData
      .getData("text")
      .replace(/\D/g, "")
      .slice(0, OTP_LENGTH);

    if (!pasted) return;

    const newOtp = [...otpValues];
    pasted.split("").forEach((char, i) => {
      newOtp[i] = char;
    });
    setOtpValues(newOtp);

    const lastIndex = Math.min(pasted.length - 1, OTP_LENGTH - 1);
    inputRefs.current[lastIndex]?.focus();
  };

  const { mutate: sendOtp } = useSendOtp();
  const { mutate: verifyOtp, isPending: isVerifying } = useVerifyOtp();
  const navigate = useNavigate();

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const otp = otpValues.join("");
    verifyOtp(
      { code: otp },
      {
        onSuccess: () => {
          queryClient.setQueryData(["user"], (oldData: any) => {
            if (!oldData) return oldData;
            return {
              ...oldData,
              data: {
                ...oldData.data,
                two_factor_verified: true,
              },
            };
          });

          navigate("/dashboard", { replace: true });
        },
      },
    );
  };

  const handleResend = () => {
    if (cooldown > 0) return;
    setOtpValues(new Array(OTP_LENGTH).fill(""));
    inputRefs.current[0]?.focus();
    startCooldown();
    sendOtp();
  };

  const isComplete = otpValues.every((v) => v !== "");

  return (
    <Box
      w="100%"
      maxW="sm"
      p={6}
      borderWidth={1}
      borderColor="gray.200"
      borderRadius="xl"
      bg="white"
      boxShadow="sm"
    >
      <form onSubmit={handleSubmit}>
        <Stack gap={6}>
          <BaseField label="Verification Code" overflow="hidden">
            <HStack gap={2} justifyContent="center" alignItems="center" flexWrap="wrap">
            
              {otpValues.map((value, index) => (
                <Input
                  key={index}
                  ref={(el) => {
                    inputRefs.current[index] = el;
                  }}
                  value={value}
                  onChange={(e) => handleChange(index, e.target.value)}
                  onKeyDown={(e) => handleKeyDown(index, e)}
                  onPaste={handlePaste} // ✅ paste support
                  w="45px"
                  h="56px"
                  textAlign="center"
                  fontSize="xl"
                  fontWeight="bold"
                  maxLength={1}
                  autoFocus={index === 0}
                  inputMode="numeric"
                  autoComplete={index === 0 ? "one-time-code" : "off"} // ✅ browser OTP autofill
                  bg="gray.50"
                  borderColor="gray.200"
                  _focus={{
                    borderColor: "brand.500",
                    boxShadow: "0 0 0 1px {colors.brand.500}",
                    bg: "white",
                  }}
                />
              ))}
            </HStack>
          </BaseField>

          <Button
            type="submit"
            w="full"
            colorPalette="brand"
            disabled={!isComplete || isVerifying || isAuthLoading}
            loading={isVerifying}
          >
            Verify Account
          </Button>

          {/* ✅ Resend with cooldown timer */}
          <Text fontSize="sm" textAlign="center" color="gray.600">
            Didn't receive the code?{" "}
            {cooldown > 0 ? (
              <Text as="span" color="gray.400" fontWeight="medium">
                Resend in {cooldown}s
              </Text>
            ) : (
              <Text
                as="span"
                color="brand.500"
                fontWeight="medium"
                cursor="pointer"
                onClick={handleResend}
                _hover={{ textDecoration: "underline" }}
              >
                Resend Code
              </Text>
            )}
          </Text>
        </Stack>
      </form>
    </Box>
  );
};

export default OTPForm;
