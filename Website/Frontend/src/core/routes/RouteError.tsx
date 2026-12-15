import { Button, Center, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useNavigate, useRouteError } from "react-router";
import { isChunkLoadError } from "./lazyWithReload";

// Shown instead of a page that threw while rendering or couldn't load (P1-22, FE-06). Inside the
// main layout it replaces the page only, so the sidebar stays.
export default function RouteError() {
  const error = useRouteError();
  const navigate = useNavigate();
  const { t } = useTranslation();
  const newVersion = isChunkLoadError(error);

  if (import.meta.env.DEV) {
    console.error(error);
  }

  return (
    <Center minH="60vh" p="6">
      <VStack gap="4" textAlign="center" role="alert">
        <Text fontSize="lg" fontWeight="semibold">
          {newVersion ? t("errors.new_version") : t("errors.page_failed")}
        </Text>
        <HStack gap="3">
          <Button onClick={() => window.location.reload()}>{t("errors.reload")}</Button>
          {!newVersion && (
            <Button variant="outline" onClick={() => navigate("/", { replace: true })}>
              {t("errors.go_home")}
            </Button>
          )}
        </HStack>
      </VStack>
    </Center>
  );
}
