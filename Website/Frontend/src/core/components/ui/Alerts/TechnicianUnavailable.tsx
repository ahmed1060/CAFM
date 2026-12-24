import { Badge, Icon, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuUserX } from "react-icons/lu";
import BaseAlert from "./BaseAlert";

/** Set by the server while work waits for a new technician because the last one isn't available (CC-28). */
export interface TechnicianUnavailableType {
  reason: string | null;
  since: string | null;
  /** On the details only. */
  technician_name?: string | null;
}

interface AlertProps {
  value?: TechnicianUnavailableType | null;
  onHold: boolean;
}

/** On the page of a request or a PPM: who had it, why they can't do it, and what to do. */
export function TechnicianUnavailableAlert({ value, onHold }: AlertProps) {
  const { t } = useTranslation();
  if (!value) return null;

  return (
    <BaseAlert status="warning" title={t("technician_unavailable.title")}>
      <Text fontSize="sm">
        {value.technician_name && (
          <>
            {/* A Latin name inside Arabic text keeps its own direction. */}
            <bdi>{value.technician_name}</bdi>:{" "}
          </>
        )}
        {t(`technician_unavailable.reasons.${value.reason ?? "other"}`)}
      </Text>
      <Text fontSize="sm">
        {t(onHold ? "technician_unavailable.on_hold" : "technician_unavailable.assign")}
      </Text>
    </BaseAlert>
  );
}

/** In a list, where the technician's name would be. */
export function TechnicianUnavailableBadge() {
  const { t } = useTranslation();
  return (
    <Badge colorPalette="orange">
      <Icon as={LuUserX} />
      {t("technician_unavailable.badge")}
    </Badge>
  );
}
