import { Button, Center, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { loadErrorKind } from "@/core/utils/loadError";

interface LoadErrorStateProps {
  error: unknown;
  /** What the page shows, so a 403 names it; left out, it says "this record". */
  record?: "work_order" | "ppm_plan" | "checklist" | "record";
  onBack: () => void;
}

/**
 * What a details page shows when its record didn't load (P1-32): no access,
 * gone, or a failure with a retry.
 */
export default function LoadErrorState({ error, record = "record", onBack }: LoadErrorStateProps) {
  const { t } = useTranslation();
  const kind = loadErrorKind(error);
  const message =
    kind === "forbidden"
      ? t(`errors.no_access_${record}`)
      : kind === "not_found"
        ? t("errors.record_not_found")
        : t("errors.failed_to_load");

  return (
    <Center h="50vh">
      <VStack>
        <Text color="red.500" role="alert">
          {message}
        </Text>
        <HStack>
          {kind === "failed" && (
            <Button variant="outline" onClick={() => window.location.reload()}>
              {t("actions.retry")}
            </Button>
          )}
          <Button variant="outline" onClick={onBack}>
            {t("actions.back")}
          </Button>
        </HStack>
      </VStack>
    </Center>
  );
}
