import { useTranslation } from "react-i18next";
import { useSearchParams } from "react-router";
import {
  Alert,
  Badge,
  Box,
  Container,
  Heading,
  Stack,
  Text,
} from "@chakra-ui/react";
import LoginForm from "../components/LoginForm";

const LoginPage = () => {
  const { t } = useTranslation("auth");
  const [params] = useSearchParams();
  return (
    <Container maxW="100%" minH="100vh" display="flex" px="0" bg="gray.50">
      {/* login form part */}
      <Box w={ {base: "100%", md: "42%"}} minW={{ base: "auto", md: "360px" }} bg="gray.100" px={{ base: 6, md: 10 }} py={12}>
        <Stack h="full" justify="center" maxW="md" mx="auto" gap={6}>
          <Stack gap={1}>
            <Heading size="xl" color="gray.800">
              {t("login.title")}
            </Heading>
            <Text color="gray.600" fontSize="sm">
              {t("login.description")}
            </Text>
          </Stack>
          {params.get("reason") === "web_access" && (
            <Alert.Root status="warning">
              <Alert.Indicator />
              <Alert.Title>{t("login.web_closed")}</Alert.Title>
            </Alert.Root>
          )}
          <LoginForm />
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
            {t("login.hero_badge")}
          </Badge>
          <Heading size="2xl" lineHeight="1.1">
            {t("login.hero_title")}
          </Heading>
          <Text maxW="2xl" color="gray.200">
            {t("login.hero_text")}
          </Text>
        </Stack>
      </Box>
    </Container>
  );
};

export default LoginPage;
