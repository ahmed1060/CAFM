import {
  Box,
  Circle,
  Flex,
  Heading,
  HStack,
  StackSeparator,
  Text,
  VStack,
} from "@chakra-ui/react";
import { LuActivity } from "react-icons/lu";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router";
import { useGetUser } from "../hooks/usersQueries";
import { VirtualizedList } from "@/core/utils/VirtualizedList";
import { timeAgo } from "@/core/utils/dateTime";

export default function RecentActivity() {
  const { t, i18n } = useTranslation("users");
  const { id } = useParams<{ id: string }>();
  const { data: userData } = useGetUser(Number(id));
  const recentActivity = userData?.data?.recent_activity;

  return (
    <Box
      bg="bg.panel"
      borderRadius="md"
      borderWidth="1px"
      borderColor="border.subtle"
      p="6"
      shadow="sm"
      maxH="xl"
      zIndex="9">
      <HStack mb="4" gap="2" zIndex="1" bg="bg.panel">
        <LuActivity size="20" />
        <Heading size="md" fontWeight="semibold">
          {t("view_user.recent_activity.title")}
        </Heading>
      </HStack>

      <VStack
        align="stretch"
        gap="0"
        separator={<StackSeparator borderColor="border.subtle" />}>
        <VirtualizedList
          height={300}
          itemHeight={10}
          items={recentActivity || []}
          renderItem={(item) => {
            return (
              <Flex
                key={item.id}
                py="4"
                justify="space-between"
                align="flex-start">
                <HStack gap="4" align="flex-start">
                  <Circle size="2" bg="teal.500" mt="2" />

                  <Box>
                    <Text fontWeight="bold" fontSize="sm" color="fg.main">
                      {item.title || "- - -"}
                    </Text>
                    <Text fontSize="xs" color="fg.muted">
                      {item.detail || "- - -"}
                    </Text>
                  </Box>
                </HStack>
                <Text fontSize="xs" color="fg.muted" textAlign="end">
                  {timeAgo(item.created_at, i18n.language)}
                </Text>
              </Flex>
            );
          }}
        />
      </VStack>
    </Box>
  );
}
