import { useTranslation } from "react-i18next";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { Box, Button, HStack, Input, Stack, Text } from "@chakra-ui/react";
import { useState, useRef, useEffect } from "react";
import BaseField from "@/core/components/ui/form/BaseField";
import { useSendOtp, useVerifyOtp } from "../hooks/otp";
import { useNavigate } from "react-router";
import { keyboardClick } from "@/core/utils/a11y";
import { toLatinDigits } from "@/core/utils/digits";

const OTP_LENGTH = 6;
const RESEND_COOLDOWN = 60;

const OTPForm = () => {
  const { t } = useTranslation("auth");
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

  const handleChange = (index: number, typed: string) => {
    const value = toLatinDigits(typed);
    if (/\D/.test(value)) return;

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
    const pasted = toLatinDigits(e.clipboardData.getData("text"))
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
          <BaseField label={t("otp.code")} overflow="hidden">
            {/* A code reads left to right in Arabic too, as it does in the email. */}
            <HStack dir="ltr" gap={2} justifyContent="center" alignItems="center" w="full">
              {otpValues.map((value, index) => (
                <Input
                  key={index}
                  id={`otp-${index}`}
                  aria-label={t("otp.digit", { number: index + 1, count: otpValues.length })}
                  ref={(el) => {
                    inputRefs.current[index] = el;
                  }}
                  value={value}
                  onChange={(e) => handleChange(index, e.target.value)}
                  onKeyDown={(e) => handleKeyDown(index, e)}
                  onPaste={handlePaste} // ✅ paste support
                  flex="1"
                  minW="0"
                  maxW="45px"
                  px="0"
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
            {t("otp.verify")}
          </Button>

          {/* ✅ Resend with cooldown timer */}
          <Text fontSize="sm" textAlign="center" color="gray.600">
            {t("otp.not_received")}{" "}
            {cooldown > 0 ? (
              <Text as="span" color="gray.500" fontWeight="medium">
                {t("otp.resend_in", { seconds: cooldown })}
              </Text>
            ) : (
              <Text
                as="span"
                color="brand.700"
                fontWeight="medium"
                cursor="pointer"
                {...keyboardClick} onClick={handleResend}
                _hover={{ textDecoration: "underline" }}
              >
                {t("otp.resend")}
              </Text>
            )}
          </Text>
        </Stack>
      </form>
    </Box>
  );
};

export default OTPForm;
