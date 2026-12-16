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
  const navigate = useNavigate();
  const cancel = useCancelOtp();

  return (
    <Container maxW="100%" minH="100vh" display="flex" px="0" bg="gray.50">
      {/* OTP form part */}
      <Box
        w={{ base: "100%", md: "42%" }}
        minW="360px"
        bg="gray.100"
        px={{ base: 6, md: 10 }}
        py={12}
      >
        <Stack h="full" justify="center" maxW="md" mx="auto" gap={6}>
          <Box>
            <IconButton
              aria-label="Go back"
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
              <LuArrowLeft />
              <Text ml={2} fontSize="sm">
                Back to Login
              </Text>
            </IconButton>

            <Stack gap={1}>
              <Heading size="xl" color="gray.800">
                Two-Factor Auth
              </Heading>
              <Text color="gray.600" fontSize="sm">
                For your security, we've sent a verification code to your
                email address.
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
            Secure Authentication
          </Badge>
          <Heading size="2xl" lineHeight="1.1">
            Protect Your Assets
          </Heading>
          <Text maxW="2xl" color="gray.200">
            Adding an extra layer of security ensures that your facility data
            remains private and accessible only by authorized personnel.
          </Text>
          <HStack pt={4} gap={{ md: 8, lg: 12 }}>
            <Box>
              <Text fontWeight="bold" fontSize="2xl">
                2FA
              </Text>
              <Text fontSize="xs" color="whiteAlpha.800">
                Enabled
              </Text>
            </Box>
            <Box>
              <Text fontWeight="bold" fontSize="2xl">
                AES-256
              </Text>
              <Text fontSize="xs" color="whiteAlpha.800">
                Encryption
              </Text>
            </Box>
            <Box>
              <Text fontWeight="bold" fontSize="2xl">
                ISO
              </Text>
              <Text fontSize="xs" color="whiteAlpha.800">
                Compliant
              </Text>
            </Box>
          </HStack>
        </Stack>
      </Box>
    </Container>
  );
};

export default OTPPage;
