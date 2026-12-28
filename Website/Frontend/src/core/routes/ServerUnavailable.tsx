import { Button, Center, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { errorStatus } from "../api/serverErrors";

/**
 * Shown to a signed-in user while the server is being updated (503, maintenance mode) or can't be
 * reached (P1-37). The user query asks again by itself, so the page opens once the server is back.
 */
export default function ServerUnavailable({ error }: { error: unknown }) {
  const { t, i18n } = useTranslation();
  const updating = errorStatus(error) === 503;

  return (
    <Center minH="100vh" p="6">
      <VStack gap="4" textAlign="center" role="alert" dir={i18n.dir()}>
        <Text fontSize="xl" fontWeight="semibold">
          {updating ? t("errors.maintenance_title") : t("errors.unavailable_title")}
        </Text>
        <Text color="fg.muted">{t("errors.unavailable_text")}</Text>
        <Button onClick={() => window.location.reload()}>{t("errors.retry")}</Button>
      </VStack>
    </Center>
  );
}
