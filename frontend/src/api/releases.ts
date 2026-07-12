import api from "./client";
import type { DashboardData } from "../types";

export const fetchDashboard = async (): Promise<DashboardData> => {
  const response = await api.get<{ data: DashboardData }>(
    "/releases/dashboard",
  );
  return response.data.data;
};
