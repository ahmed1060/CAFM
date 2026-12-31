import { useRoleLabel } from "@/core/hooks/useRoleLabel";
import { Avatar, Badge, Box, Flex, Icon, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuMail, LuPhone, LuShield } from "react-icons/lu";
import { useGetUser } from "../hooks/usersQueries";
import { statusColorMap, UserRole } from "../utils/user.constants";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useParams } from "react-router";
import type { DepartmentsTypes, UsersType } from "../types/users.types";
import { useEnumLabel } from "@/core/hooks/useEnumLabels";

export function UserProfile() {
  const { t, i18n } = useTranslation("users");
  const roleLabel = useRoleLabel();
  const enumLabel = useEnumLabel();
  const lang = i18n.language as "en" | "ar";
  const { id } = useParams<{ id: string }>();
  const { data, isLoading } = useGetUser(Number(id));
  const user = data?.data as UsersType;


  return isLoading ? (
    <BaseLoader minH="200px" w="full" />
  ) : (
    <BaseCard boxShadow="sm" p={6}>
      <Flex gap={6} align="flex-start">
        <Avatar.Root
          size="2xl"
          bg="gray.200"
          color="white"
          border={"red"}
          display={{ base: "none", lg: "flex" }}>
          <Avatar.Fallback
            fontWeight="semibold"
            fontSize="lg"
            name={user?.full_name || "- - -"}
          />
        </Avatar.Root>

        <Box w={"full"} display={"flex"} flexDirection={"column"}>
          <Flex justify="space-between" align="flex-start" mb={5}>
            <Box>
              <Text fontSize="xl" fontWeight="bold">
                {user?.full_name || "- - -"}
              </Text>
              <Text fontSize="sm" color="gray.500">
                {t("view_user.profile.employee_id")}:{" "}
                {user?.employee_id || "- - -"}
              </Text>
            </Box>

            <Badge
              colorPalette={statusColorMap[user?.status]}
              variant="subtle"
              borderRadius="full"
              px={3}
              py={1}>
              {enumLabel("user_status", user?.status, "- - -")}
            </Badge>
          </Flex>

          <Box
            display="grid"
            gridTemplateColumns={{ base: "1fr", lg: "repeat(2, 1fr)" }}
            gap={6}>
            <Box>
              <Flex align="center" gap={1.5} mb={1}>
                <Icon as={LuMail} color="gray.500" boxSize={4} />
                <Text fontSize="sm" color="gray.500">
                  {t("view_user.profile.email")}
                </Text>
              </Flex>
              <Text fontSize="sm" fontWeight="bold" color="gray.800">
                {user.email || "- - -"}
              </Text>
            </Box>

            <Box>
              <Flex align="center" gap={1.5} mb={1}>
                <Icon as={LuPhone} color="gray.500" boxSize={4} />
                <Text fontSize="sm" color="gray.500">
                  {t("view_user.profile.phone")}
                </Text>
              </Flex>
              <Text fontSize="sm" fontWeight="bold" color="gray.800">
                <bdi>{user?.phone || "- - -"}</bdi>
              </Text>
            </Box>

            <Box>
              <Flex align="center" gap={1.5} mb={1}>
                <Icon as={LuShield} color="gray.500" boxSize={4} />
                <Text fontSize="sm" color="gray.500">
                  {t("view_user.profile.role")}
                </Text>
              </Flex>
              <Badge
                colorPalette={UserRole[user.role as keyof typeof UserRole]}
                variant="subtle"
                borderRadius="md"
                px={3}
                py={1}
                fontSize="sm">
                {roleLabel(user.role)}
              </Badge>
            </Box>
            <Box>
              <Text fontSize="sm" color="gray.500" mb={1}>
                {t("platform.title")}
              </Text>
              <Text fontSize="sm" fontWeight="bold" color="gray.800">
                {[user.web_access && t("platform.web"), user.mobile_access && t("platform.mobile")]
                  .filter(Boolean)
                  .join(" · ")}
              </Text>
            </Box>
            {/* department */}
            {user?.role === "site_manager" ? (
              <Box>
                <Text fontSize="sm" color="gray.500" mb={1}>
                  {t("view_user.departments")}
                </Text>
                <Box gap={2} display={"flex"} flexWrap="wrap">
                  {user?.departments?.map((department: DepartmentsTypes) => (
                    <Badge
                      colorPalette="purple"
                      variant="subtle"
                      borderRadius="md"
                      px={3}
                      py={1}
                      fontSize="sm"
                      key={department.id}>
                      {typeof department.name === "string"
                        ? department.name
                        : department.name?.[lang] || "- - -"}
                    </Badge>
                  ))}
                </Box>
              </Box>
            ) : (
              <Box>
                <Text fontSize="sm" color="gray.500" mb={1}>
                  {t("view_user.profile.department")}
                </Text>
                <Text fontSize="sm" fontWeight="bold" color="gray.800">
                  {typeof user.department_name === "string"
                    ? user.department_name
                    : user.department_name?.[lang] || "- - -"}
                </Text>
              </Box>
            )}
          </Box>
        </Box>
      </Flex>
    </BaseCard>
  );
}
