import { useTranslation } from "react-i18next";
import {
  Badge,
  Box,
  Container,
  Heading,
  HStack,
  Stack,
  Text,
  IconButton,
} from "@chakra-ui/react";
import { LuArrowLeft } from "react-icons/lu";
import { useNavigate } from "react-router";
import OTPForm from "../components/OTPForm";
import { useCancelOtp } from "../hooks/otp";

const OTPPage = () => {
  const { t } = useTranslation("auth");
  const navigate = useNavigate();
  const cancel = useCancelOtp();

  return (
    <Container maxW="100%" minH="100vh" display="flex" px="0" bg="gray.50">
      {/* OTP form part */}
      <Box
        w={{ base: "100%", md: "42%" }}
        minW={{ base: "auto", md: "360px" }}
        bg="gray.100"
        px={{ base: 6, md: 10 }}
        py={12}
      >
        <Stack h="full" justify="center" maxW="md" mx="auto" gap={6}>
          <Box>
            <IconButton
              aria-label={t("otp.back")}
              variant="ghost"
              size="sm"
              mb={4}
              onClick={() => {
                cancel.mutate(undefined, {
                  onSettled: () => navigate("/login", { replace: true }),
                });
              }}
              color="gray.600"
            >
              <LuArrowLeft className="rtl-flip" />
              <Text ms={2} fontSize="sm">
                {t("otp.back_to_login")}
              </Text>
            </IconButton>

            <Stack gap={1}>
              <Heading size="xl" color="gray.800">
                {t("otp.title")}
              </Heading>
              <Text color="gray.600" fontSize="sm">
                {t("otp.description")}
              </Text>
            </Stack>
          </Box>

          <OTPForm />
        </Stack>
      </Box>

      {/* background part */}
      <Box
        flex="1"
        display={{ base: "none", md: "block" }}
        position="relative"
        bgImage="image-set(url('/images/auth/login-hero-building.webp') type('image/webp'), url('/images/auth/login-hero-building.jpg') type('image/jpeg'))"
        bgSize="cover"
        bgPos="center"
        overflow="hidden"
      >
        <Box
          position="absolute"
          inset="0"
          bg="linear-gradient(to top, {colors.brand.900}, {colors.brand.900/10})"
        />

        <Stack
          position="absolute"
          bottom={{ md: 10, lg: 14 }}
          left={{ md: 10, lg: 14 }}
          right={{ md: 10, lg: 14 }}
          color="white"
          gap={4}
        >
          <Badge
            w="fit-content"
            borderRadius="full"
            px={3}
            py={1}
            bg="whiteAlpha.250"
          >
            {t("otp.hero_badge")}
          </Badge>
          <Heading size="2xl" lineHeight="1.1">
            {t("otp.hero_title")}
          </Heading>
          <Text maxW="2xl" color="gray.200">
            {t("otp.hero_text")}
          </Text>
          <HStack pt={4} gap={{ md: 8, lg: 12 }}>
            <Box>
              <Text fontWeight="bold" fontSize="2xl">
                2FA
              </Text>
              <Text fontSize="xs" color="whiteAlpha.800">
                {t("otp.enabled")}
              </Text>
            </Box>
            <Box>
              <Text fontWeight="bold" fontSize="2xl">
                AES-256
              </Text>
              <Text fontSize="xs" color="whiteAlpha.800">
                {t("otp.encryption")}
              </Text>
            </Box>
            <Box>
              <Text fontWeight="bold" fontSize="2xl">
                ISO
              </Text>
              <Text fontSize="xs" color="whiteAlpha.800">
                {t("otp.compliant")}
              </Text>
            </Box>
          </HStack>
        </Stack>
      </Box>
    </Container>
  );
};

export default OTPPage;
