import { useTranslation } from "react-i18next";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Button, HStack, VStack } from "@chakra-ui/react";
import { LuBell } from "react-icons/lu";
import OrientationSwitch from "./OrientationSwitch";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { useEditCompany } from "@/dashboard/companies/hooks/companiesMutations";
import { useEffect } from "react";
import { Controller, useForm, type SubmitHandler } from "react-hook-form";

export default function NotificationSettings() {
  const { t } = useTranslation("settings");
  interface NotificationSettingsInputs {
    email: boolean;
    push: boolean;
    sla_breach_alerts: boolean;
    daily_summary: boolean;
    weekly_report: boolean;
  }

  const { user } = useAuth();
  const { mutate: updateCompany, isPending: isUpdating } = useEditCompany();

  const { control, handleSubmit, reset } = useForm<NotificationSettingsInputs>({
    defaultValues: {
      email: false,
      push: false,
      sla_breach_alerts: false,
      daily_summary: false,
      weekly_report: false,
    },
  });

  useEffect(() => {
    const ns = user?.data?.current_site?.company?.notification_settings;
    if (!ns) return;
    reset({
      email: ns.email,
      push: ns.push,
      sla_breach_alerts: ns.sla_breach_alerts,
      daily_summary: ns.daily_summary,
      weekly_report: ns.weekly_report,
    });
  }, [user, reset]);

  const onSubmit: SubmitHandler<NotificationSettingsInputs> = (values) => {
    if (!user?.data?.current_site?.company?.id) return;

    updateCompany({
      id: user?.data?.current_site?.company?.id ?? 0,
      notification_settings: {
        email: values.email,
        push: values.push,
        sla_breach_alerts: values.sla_breach_alerts,
        daily_summary: values.daily_summary,
        weekly_report: values.weekly_report,
      },
    });
  };

  return (
    <BaseCard
      title={
        <HStack>
          <LuBell />
          {t("notifications.title")}
        </HStack>
      }
      borderRadius="xl"
    >
      <form onSubmit={handleSubmit(onSubmit)}>
        <VStack pt="4" gap="4">
          <Controller
            name="email"
            control={control}
            render={({ field }) => (
              <OrientationSwitch
                title={t("notifications.email")}
                description={t("notifications.email_desc")}
                checked={field.value}
                onToggle={field.onChange}
                disabled={!user?.data?.current_site?.company?.id}
              />
            )}
          />

          <Controller
            name="push"
            control={control}
            render={({ field }) => (
              <OrientationSwitch
                title={t("notifications.push")}
                description={t("notifications.push_desc")}
                checked={field.value}
                onToggle={field.onChange}
                disabled={!user?.data?.current_site?.company?.id}
              />
            )}
          />

          <Controller
            name="sla_breach_alerts"
            control={control}
            render={({ field }) => (
              <OrientationSwitch
                title={t("notifications.sla")}
                description={t("notifications.sla_desc")}
                checked={field.value}
                onToggle={field.onChange}
                disabled={!user?.data?.current_site?.company?.id}
              />
            )}
          />

          <Controller
            name="daily_summary"
            control={control}
            render={({ field }) => (
              <OrientationSwitch
                title={t("notifications.daily")}
                description={t("notifications.daily_desc")}
                checked={field.value}
                onToggle={field.onChange}
                disabled={!user?.data?.current_site?.company?.id}
              />
            )}
          />

          <Controller
            name="weekly_report"
            control={control}
            render={({ field }) => (
              <OrientationSwitch
                borderBottomWidth="0px"
                title={t("notifications.weekly")}
                description={t("notifications.weekly_desc")}
                checked={field.value}
                onToggle={field.onChange}
                disabled={!user?.data?.current_site?.company?.id}
              />
            )}
          />
          <Button
            type="submit"
            alignSelf="flex-start"
            mt="3"
            loading={isUpdating}
            disabled={!user?.data?.current_site?.company?.id}
          >
            {t("notifications.save")}
          </Button>
        </VStack>
      </form>
    </BaseCard>
  );
}
