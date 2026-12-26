import { formatDateTime } from "@/core/utils/dateTime";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { useTranslation } from "react-i18next";
import { HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { LuClock } from "react-icons/lu";
import type { UsersType } from "../types/users.types";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

export default function LoginInformation({
  userData,
  isLoading,
}: {
  userData: UsersType | undefined;
  isLoading: boolean;
}) {
  const { t } = useTranslation("users");
  return (
    <BaseCard title={t("view_user.login_information.title")}>
      <VStack align="start" gap="1" w={"full"}>
        <HStack align="center" gap="1" fontSize="xs" color="gray.500">
          <Icon as={LuClock} />
          <Text>{t("view_user.login_information.last_login")}</Text>
        </HStack>
        {isLoading ? (
          <BaseLoader />
        ) : (
          <Text fontWeight="medium" fontSize="xs">
            <bdi dir="ltr">{formatDateTime(userData?.updated_at)}</bdi>
          </Text>
        )}
      </VStack>
    </BaseCard>
  );
}
