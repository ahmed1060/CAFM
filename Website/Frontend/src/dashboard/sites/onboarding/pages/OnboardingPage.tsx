import {
  Box,
  Container,
  Heading,
  Text,
  VStack,
  Button,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import OnboardingWizard from "../components/OnboardingWizard";
import { OnboardingProvider } from "../context/OnboardingContext";
import { useParams, useNavigate } from "react-router";
import { useGetSiteDetails } from "../../hooks/sitesQueries";
import { LuChevronLeft } from "react-icons/lu";

export default function OnboardingPage() {
  const {
    t,
    i18n: { language },
  } = useTranslation("onboarding");
  const currentLang = language as "ar" | "en";
  const { id } = useParams();
  const navigate = useNavigate();
  const { data: siteResponse } = useGetSiteDetails(id || "");
  const site = siteResponse?.data?.data;
  const siteName = site?.name?.[currentLang] || site?.name?.en || "...";
  const location = site
    ? `${site.city ? site.city + ", " : ""}${site.country || ""}`
    : "";

  return (
    <OnboardingProvider>
      <Container maxW="container.xl" py={8}>
        <VStack gap={10} alignItems="stretch">
          <VStack alignItems="start" gap={6}>
            <Button
              variant="outline"
              size="sm"
              onClick={() => navigate("/sites")}
              borderRadius="md"
              bg="white"
              px={4}
              color="gray.700"
              fontWeight="medium"
            >
              <LuChevronLeft className="rtl-flip" /> {t("actions.cancel")}
            </Button>

            <Box>
              <Heading size="3xl" fontWeight="bold" color="gray.800" mb={1}>
                {t("title")}: {siteName}
              </Heading>
              <Text color="gray.500" fontSize="lg">
                {t(
                  "description",
                  { location: location }
                )}
              </Text>
            </Box>
          </VStack>
          <OnboardingWizard />
        </VStack>
      </Container>
    </OnboardingProvider>
  );
}

