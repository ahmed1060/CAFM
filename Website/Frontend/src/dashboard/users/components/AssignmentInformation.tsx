import { useGetUser } from "../hooks/usersQueries";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router";
import {
  Box,
  GridItem,
  Heading,
  HStack,
  SimpleGrid,
  Text,
  VStack,
} from "@chakra-ui/react";
import { LuBuilding2, LuCalendar, LuMapPin } from "react-icons/lu";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import moment from "moment";

export default function AssignmentInformation() {
  const { t } = useTranslation("users");
  const { id } = useParams<{ id: string }>();
  const { data, isLoading } = useGetUser(Number(id));
  const user = data?.data;

  {
    return isLoading ? (
      <BaseLoader minH="200px" w="full" />
    ) : (
      <Box boxShadow="sm" p={6} rounded="md">
        <HStack mb="6" gap="3">
          <Heading size="md" fontWeight="semibold">
            {t("view_user.assignment.title")}
          </Heading>
        </HStack>
        <SimpleGrid pt="4" gap={3} columns={{ base: 1, md: 3 }}>
          <GridItem>
            <Box>
              <VStack alignItems="flex-start" gap="1">
                <HStack fontSize="sm" color="gray.600">
                  <LuBuilding2 />
                  {t("view_user.assignment.company")}
                </HStack>
                <Text fontSize="sm" fontWeight="medium" color="gray.800">
                  {user?.current_site?.company?.name || "- - -"}
                </Text>
              </VStack>
            </Box>
          </GridItem>
          <GridItem>
            <Box>
              <VStack alignItems="flex-start" gap="1">
                <HStack fontSize="sm" color="gray.600">
                  <LuMapPin />
                  {t("view_user.assignment.primary_site")}
                </HStack>
                <Text fontSize="sm" fontWeight="medium" color="gray.800">
                  {user?.current_site?.name || "- - -"}
                </Text>
              </VStack>
            </Box>
          </GridItem>
          <GridItem>
            <Box>
              <VStack alignItems="flex-start" gap="1">
                <HStack fontSize="sm" color="gray.600">
                  <LuCalendar />
                  {t("view_user.assignment.assigned_since")}
                </HStack>
                <Text fontSize="sm" fontWeight="medium" color="gray.800">
                  {moment(user?.created_at).format("YYYY-MM-DD , h:mm A") ||
                    "- - -"}
                </Text>
              </VStack>
            </Box>
          </GridItem>
        </SimpleGrid>
      </Box>
    );
  }
}
