import { Controller, useWatch } from "react-hook-form";
import type { Control, FieldErrors } from "react-hook-form";
import { Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseCheckbox from "@/core/components/ui/form/BaseCheckbox";
import type { UpdateUserPayload } from "../types/users.types";

interface PlatformAccessProps {
  control: Control<UpdateUserPayload>;
  errors: FieldErrors<UpdateUserPayload>;
}

/** Where the user may work: the web, the mobile app or both (IC-23). A super admin always has both. */
export default function PlatformAccess({ control, errors }: PlatformAccessProps) {
  const { t } = useTranslation("users");
  const [role, web, mobile] = useWatch({ control, name: ["role", "web_access", "mobile_access"] });
  const isSuperAdmin = role === "super_admin";
  const nowhere = !isSuperAdmin && !web && !mobile;
  // Our own rule is read from the two boxes, so it goes away with either; the rest is the server's.
  const refused = errors.web_access?.type === "validate" ? undefined : errors.web_access?.message;
  const error = nowhere ? t("platform.choose_one") : refused;

  return (
    <BaseCard title={t("platform.title")} rounded="xl">
      <VStack align="start" gap="3" role="group" aria-label={t("platform.title")}>
        <Text fontSize="xs" color="fg.muted">
          {isSuperAdmin ? t("platform.super_admin") : t("platform.description")}
        </Text>
        <Controller
          name="web_access"
          control={control}
          rules={{
            validate: (value, form) => form.role === "super_admin" || !!value || !!form.mobile_access,
          }}
          render={({ field }) => (
            <BaseCheckbox
              label={t("platform.web")}
              checked={isSuperAdmin || !!field.value}
              disabled={isSuperAdmin}
              onCheckedChange={(e) => field.onChange(e.checked === true)}
            />
          )}
        />
        <Controller
          name="mobile_access"
          control={control}
          render={({ field }) => (
            <BaseCheckbox
              label={t("platform.mobile")}
              checked={isSuperAdmin || !!field.value}
              disabled={isSuperAdmin}
              onCheckedChange={(e) => field.onChange(e.checked === true)}
            />
          )}
        />
        {error && (
          <Text fontSize="xs" color="fg.error" role="alert">
            {error}
          </Text>
        )}
      </VStack>
    </BaseCard>
  );
}
